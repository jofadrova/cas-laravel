<?php

namespace App\Correspondencia\Http\Controllers\Admin;

use App\Correspondencia\Http\Controllers\Controller;
use App\Correspondencia\Http\Requests\Admin\DocumentTypeRequest;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Services\CitePatternRenderer;
use App\Correspondencia\Services\DocxTemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DocumentTypeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,inactive']]);
        $types = DocumentType::query()
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($query) => $query->where('name', 'like', "%{$q}%")->orWhere('abbreviation', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('active', false))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('correspondencia.admin.document-types.index', compact('types', 'filters'));
    }

    public function create(): View
    {
        return view('correspondencia.admin.document-types.create', $this->formData());
    }

    public function store(DocumentTypeRequest $request): RedirectResponse
    {
        $data = $this->persistedData($request);
        $type = DB::connection('correspondencia')->transaction(function () use ($request, $data): DocumentType {
            $type = DocumentType::create($data);
            $this->audit($request, 'document_type_created', $type, $data);

            return $type;
        });

        return redirect()->route('correspondencia.admin.document-types.show', $type)->with('success', 'Tipo de documento creado correctamente.');
    }

    public function show(DocumentType $documentType): View
    {
        return view('correspondencia.admin.document-types.show', ['documentType' => $documentType, 'tokens' => CitePatternRenderer::TOKENS]);
    }

    public function edit(DocumentType $documentType): View
    {
        return view('correspondencia.admin.document-types.edit', $this->formData($documentType));
    }

    public function update(DocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        $data = $this->persistedData($request, $documentType);
        DB::connection('correspondencia')->transaction(function () use ($request, $documentType, $data): void {
            $documentType->update($data);
            $this->audit($request, 'document_type_updated', $documentType, $data);
        });

        return redirect()->route('correspondencia.admin.document-types.show', $documentType)->with('success', 'Tipo de documento actualizado correctamente.');
    }

    public function destroy(Request $request, DocumentType $documentType): RedirectResponse
    {
        DB::connection('correspondencia')->transaction(function () use ($request, $documentType): void {
            $documentType->update(['active' => false]);
            $documentType->delete();
            $this->audit($request, 'document_type_deleted', $documentType);
        });

        return redirect()->route('correspondencia.admin.document-types.index')->with('success', 'Tipo de documento dado de baja.');
    }

    private function formData(?DocumentType $documentType = null): array
    {
        return ['documentType' => $documentType, 'tokens' => CitePatternRenderer::TOKENS, 'exampleValues' => CitePatternRenderer::exampleValues($documentType?->abbreviation ?? 'INF'), 'docxPlaceholders' => DocxTemplateRenderer::PLACEHOLDERS];
    }

    private function persistedData(DocumentTypeRequest $request, ?DocumentType $documentType = null): array
    {
        $data = $request->safe()->except(['template', 'route_template', 'remove_template', 'remove_route_template']);
        foreach (['template' => 'template_path', 'route_template' => 'route_template_path'] as $input => $column) {
            if (($request->boolean('remove_'.$input) || $request->hasFile($input)) && $documentType?->{$column}) {
                Storage::disk('local')->delete($documentType->{$column});
                $data[$column] = null;
            }
            if ($request->hasFile($input)) {
                $data[$column] = $request->file($input)->store('correspondencia/document-templates', 'local');
            }
        }
        if (! $data['uses_routes']) {
            if ($documentType?->route_template_path) {
                Storage::disk('local')->delete($documentType->route_template_path);
            }
            $data['route_template_path'] = null;
        }

        return $data;
    }

    private function audit(Request $request, string $action, DocumentType $type, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'subject_user_id' => null, 'action' => $action, 'changes' => json_encode(['document_type_id' => $type->id] + $changes, JSON_UNESCAPED_UNICODE), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
