<?php

namespace App\Correspondencia\Http\Controllers\Admin;

use App\Correspondencia\Http\Controllers\Controller;
use App\Correspondencia\Http\Requests\Admin\StoreOfficeRequest;
use App\Correspondencia\Http\Requests\Admin\UpdateOfficeRequest;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfficeController extends Controller
{
    public function organization(): View
    {
        $institutions = Institution::query()
            ->withCount(['offices', 'offices as active_offices_count' => fn ($query) => $query->where('active', true)])
            ->orderByDesc('active')
            ->orderBy('name')
            ->get();

        return view('correspondencia.admin.offices.organization', compact('institutions'));
    }

    public function index(Institution $institution): View
    {
        $offices = $institution->offices()->get();
        $tree = $this->tree($offices);

        return view('correspondencia.admin.offices.index', compact('institution', 'offices', 'tree'));
    }

    public function organizationChart(Institution $institution): View
    {
        $tree = $this->tree($institution->offices()->get());

        return view('correspondencia.admin.offices.chart', compact('institution', 'tree'));
    }

    public function create(Institution $institution): View
    {
        $offices = $institution->offices()->get();
        $parentOptions = $this->parentOptions($offices);
        $hasRoot = $offices->contains(fn (Office $office) => $office->parent_id === null);

        return view('correspondencia.admin.offices.create', compact('institution', 'parentOptions', 'hasRoot'));
    }

    public function store(StoreOfficeRequest $request, Institution $institution): RedirectResponse
    {
        $data = $this->normalized($request->validated());
        $this->validateHierarchy($institution, $data);
        $data['institution_id'] = $institution->id;
        $data['root_guard'] = $data['parent_id'] === null ? 1 : null;

        $office = DB::connection('correspondencia')->transaction(function () use ($request, $data): Office {
            $office = Office::create($data);
            $this->audit($request, $office, 'office_created', $data);

            return $office;
        });

        return redirect()->route('correspondencia.admin.offices.show', [$institution, $office])->with('success', 'Oficina creada correctamente.');
    }

    public function show(Institution $institution, Office $office): View
    {
        $office->load(['parent', 'children']);

        return view('correspondencia.admin.offices.show', compact('institution', 'office'));
    }

    public function edit(Institution $institution, Office $office): View
    {
        $excludedIds = $office->descendantIds()->push($office->id);
        $offices = $institution->offices()->whereNotIn('id', $excludedIds)->get();
        $parentOptions = $this->parentOptions($offices);
        $hasRoot = true;

        return view('correspondencia.admin.offices.edit', compact('institution', 'office', 'parentOptions', 'hasRoot'));
    }

    public function update(UpdateOfficeRequest $request, Institution $institution, Office $office): RedirectResponse
    {
        $data = $this->normalized($request->validated());
        $this->validateHierarchy($institution, $data, $office);
        $data['root_guard'] = $data['parent_id'] === null ? 1 : null;

        DB::connection('correspondencia')->transaction(function () use ($request, $office, $data): void {
            $office->update($data);
            $this->audit($request, $office, 'office_updated', $data);
        });

        return redirect()->route('correspondencia.admin.offices.show', [$institution, $office])->with('success', 'Oficina actualizada correctamente.');
    }

    public function destroy(Request $request, Institution $institution, Office $office): RedirectResponse
    {
        if ($office->children()->exists()) {
            return back()->with('error', 'No puede eliminar una oficina con dependencias subordinadas. Reubíquelas primero.');
        }

        if ($office->users()->exists()) {
            return back()->with('error', 'No puede eliminar una oficina que todavía tiene usuarios asignados. Reasígnelos primero.');
        }

        DB::connection('correspondencia')->transaction(function () use ($request, $office): void {
            $this->audit($request, $office, 'office_deleted');
            $office->delete();
        });

        return redirect()->route('correspondencia.admin.offices.index', $institution)->with('success', 'Oficina eliminada correctamente.');
    }

    private function validateHierarchy(Institution $institution, array $data, ?Office $office = null): void
    {
        $root = $institution->offices()->whereNull('parent_id')->when($office, fn ($query) => $query->whereKeyNot($office->id))->first();
        $parent = $data['parent_id'] ? Office::find($data['parent_id']) : null;

        if ($parent && $parent->institution_id !== $institution->id) {
            throw ValidationException::withMessages(['parent_id' => 'La dependencia superior debe pertenecer a la misma institución.']);
        }

        if ($data['parent_id'] === null && $root) {
            throw ValidationException::withMessages(['parent_id' => 'La institución ya tiene una cabeza. Seleccione una dependencia superior.']);
        }

        if ($office && $office->parent_id === null && $data['parent_id'] !== null) {
            throw ValidationException::withMessages(['parent_id' => 'La cabeza institucional no puede depender de otra oficina.']);
        }

        if ($office && $data['parent_id'] && $office->descendantIds()->contains((int) $data['parent_id'])) {
            throw ValidationException::withMessages(['parent_id' => 'No puede mover una oficina dentro de una de sus propias dependencias.']);
        }

        if ($data['active'] && $parent && ! $parent->active) {
            throw ValidationException::withMessages(['active' => 'Una oficina activa no puede depender de una oficina inactiva.']);
        }

        if ($office && ! $data['active'] && $office->children()->where('active', true)->exists()) {
            throw ValidationException::withMessages(['active' => 'Antes de desactivar esta oficina debe desactivar o reubicar sus dependencias activas.']);
        }
    }

    private function normalized(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'acronym' => filled($data['acronym'] ?? null) ? Str::upper(trim($data['acronym'])) : null,
            'document_code' => Str::upper(trim($data['document_code'])),
            'document_header' => filled($data['document_header'] ?? null) ? trim($data['document_header']) : null,
            'parent_id' => filled($data['parent_id'] ?? null) ? (int) $data['parent_id'] : null,
            'sort_order' => (int) $data['sort_order'],
            'active' => (bool) $data['active'],
        ];
    }

    private function tree(Collection $offices): Collection
    {
        $grouped = $offices->groupBy(fn (Office $office) => $office->parent_id ?? 0);

        $attachChildren = function (Office $office) use (&$attachChildren, $grouped): Office {
            $children = $grouped->get($office->id, collect())->map(fn (Office $child) => $attachChildren($child));
            $office->setRelation('treeChildren', $children);

            return $office;
        };

        return $grouped->get(0, collect())->map(fn (Office $root) => $attachChildren($root));
    }

    private function parentOptions(Collection $offices): array
    {
        $tree = $this->tree($offices);
        $options = [];

        $walk = function (Collection $nodes, int $depth = 0) use (&$walk, &$options): void {
            foreach ($nodes as $node) {
                $options[$node->id] = str_repeat('— ', $depth).$node->name;
                $walk($node->treeChildren, $depth + 1);
            }
        };

        $walk($tree);

        return $options;
    }

    private function audit(Request $request, Office $office, string $action, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert([
            'actor_id' => $request->user()->id,
            'subject_user_id' => null,
            'action' => $action,
            'changes' => json_encode(['office_id' => $office->id, 'institution_id' => $office->institution_id] + $changes, JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
