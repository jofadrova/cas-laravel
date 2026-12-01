<?php

namespace App\Correspondencia\Http\Controllers\Admin;

use App\Correspondencia\Http\Controllers\Controller;
use App\Correspondencia\Http\Requests\Admin\StoreInstitutionRequest;
use App\Correspondencia\Http\Requests\Admin\UpdateInstitutionRequest;
use App\Correspondencia\Models\Institution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class InstitutionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $institutions = Institution::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('full_acronym', 'like', "%{$search}%")
                    ->orWhere('route_code', 'like', "%{$search}%"));
            })
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->where('active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $query) => $query->where('active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('correspondencia.admin.institutions.index', compact('institutions', 'filters'));
    }

    public function create(): View
    {
        return view('correspondencia.admin.institutions.create');
    }

    public function store(StoreInstitutionRequest $request): RedirectResponse
    {
        $data = $this->normalized($request->safe()->except('logo'));
        $logoPath = $this->storeLogo($request);
        $data['logo_path'] = $logoPath;

        try {
            $institution = DB::connection('correspondencia')->transaction(function () use ($request, $data): Institution {
                $institution = Institution::create($data);
                $this->audit($request, $institution, 'institution_created', $data);

                return $institution;
            });
        } catch (Throwable $exception) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            throw $exception;
        }

        return redirect()->route('correspondencia.admin.institutions.show', $institution)->with('success', 'Institución creada correctamente.');
    }

    public function show(Institution $institution): View
    {
        return view('correspondencia.admin.institutions.show', compact('institution'));
    }

    public function edit(Institution $institution): View
    {
        return view('correspondencia.admin.institutions.edit', compact('institution'));
    }

    public function update(UpdateInstitutionRequest $request, Institution $institution): RedirectResponse
    {
        $data = $this->normalized($request->safe()->except(['logo', 'remove_logo']));
        $oldLogo = $institution->logo_path;
        $newLogo = $this->storeLogo($request);

        if ($newLogo) {
            $data['logo_path'] = $newLogo;
        } elseif ($request->boolean('remove_logo')) {
            $data['logo_path'] = null;
        }

        try {
            DB::connection('correspondencia')->transaction(function () use ($request, $institution, $data): void {
                $institution->update($data);
                $this->audit($request, $institution, 'institution_updated', $data);
            });
        } catch (Throwable $exception) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }
            throw $exception;
        }

        if (($newLogo || $request->boolean('remove_logo')) && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()->route('correspondencia.admin.institutions.show', $institution)->with('success', 'Institución actualizada correctamente.');
    }

    public function destroy(Request $request, Institution $institution): RedirectResponse
    {
        if ($institution->offices()->exists()) {
            return back()->with('error', 'No puede eliminar una institución que todavía tiene oficinas.');
        }

        DB::connection('correspondencia')->transaction(function () use ($request, $institution): void {
            $this->audit($request, $institution, 'institution_deleted');
            $institution->delete();
        });

        return redirect()->route('correspondencia.admin.institutions.index')->with('success', 'Institución eliminada correctamente.');
    }

    private function normalized(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'full_acronym' => filled($data['full_acronym'] ?? null) ? Str::upper(trim($data['full_acronym'])) : null,
            'route_code' => Str::upper(trim($data['route_code'])),
            'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
            'phones' => filled($data['phones'] ?? null) ? trim($data['phones']) : null,
            'active' => (bool) $data['active'],
        ];
    }

    private function storeLogo(Request $request): ?string
    {
        if (! $request->hasFile('logo')) {
            return null;
        }

        $file = $request->file('logo');
        $filename = Str::uuid().'.'.$file->extension();

        return $file->storeAs('correspondencia/institutions/logos', $filename, 'public');
    }

    private function audit(Request $request, Institution $institution, string $action, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert([
            'actor_id' => $request->user()->id,
            'subject_user_id' => null,
            'action' => $action,
            'changes' => json_encode(['institution_id' => $institution->id] + $changes, JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
