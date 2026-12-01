<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Http\Requests\StoreDocumentRequest;
use App\Correspondencia\Http\Requests\UploadDocumentFileRequest;
use App\Correspondencia\Http\Requests\ComposeDocumentRequest;
use App\Correspondencia\Http\Requests\UpdateDocumentMetadataRequest;
use App\Correspondencia\Http\Requests\StoreDocumentDerivationRequest;
use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\DocumentArchive;
use App\Correspondencia\Models\DocumentFolder;
use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\User;
use App\Correspondencia\Services\DocumentCiteService;
use App\Correspondencia\Services\DocxTemplateRenderer;
use App\Correspondencia\Services\RichTextSanitizer;
use App\Correspondencia\Services\RouteNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:draft,composed,routed'], 'document_type_id' => ['nullable', 'integer', 'exists:correspondencia.document_types,id'], 'route' => ['nullable', 'in:with,without']]);
        $base = Document::query()->where('created_by', $request->user()->id);
        $counts = ['total' => (clone $base)->count(), 'draft' => (clone $base)->where('status', 'draft')->count(), 'composed' => (clone $base)->where('status', 'composed')->count(), 'routed' => (clone $base)->where('status', 'routed')->count()];
        $documents = $base->with(['type', 'recipient', 'routeSheet', 'externalCorrespondence'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query->where('cite', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")->orWhere('recipient_name', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['document_type_id'] ?? null, fn (Builder $query, int|string $type) => $query->where('document_type_id', $type))
            ->when(($filters['route'] ?? null) === 'with', fn (Builder $query) => $query->whereHas('routeSheet'))
            ->when(($filters['route'] ?? null) === 'without', fn (Builder $query) => $query->whereDoesntHave('routeSheet'))
            ->latest('created_at')->paginate(15)->withQueryString();

        return view('correspondencia.documents.index', ['documents' => $documents, 'counts' => $counts, 'filters' => $filters, 'types' => DocumentType::query()->where('active', true)->orderBy('name')->get()]);
    }

    public function create(): View|RedirectResponse
    {
        $user = request()->user()->load('office.institution');
        if (! $user->office || ! $user->office->active || ! $user->office->institution?->active) {
            return redirect()->route('correspondencia.dashboard')->with('error', 'Tu usuario necesita una oficina institucional activa. Solicita al administrador que revise tu asignación antes de crear un documento.');
        }
        $responseDerivation = null;
        if (request()->filled('response_to')) {
            $responseDerivation = DocumentDerivation::query()->with(['document.type', 'creator.office'])->findOrFail(request()->integer('response_to'));
            abort_unless($responseDerivation->derived_to === $user->id && in_array($responseDerivation->status, ['in_progress', 'responded'], true), 403);
            if ($responseDerivation->response_document_id) {
                return redirect()->route('correspondencia.documents.show', $responseDerivation->response_document_id)->with('success', 'La derivación ya tiene un documento de respuesta relacionado.');
            }
        }
        $types = $user->is_admin
            ? DocumentType::query()->where('active', true)->orderBy('name')->get()
            : $user->permittedDocumentTypes()->where('document_types.active', true)->orderBy('document_types.name')->get();

        return view('correspondencia.documents.create', [
            'types' => $types,
            'recipients' => User::query()->where('active', true)->documentaryWorkers()->whereKeyNot($user->id)->with('office.institution')->orderBy('name')->get(),
            'user' => $user,
            'responseDerivation' => $responseDerivation,
        ]);
    }

    public function store(StoreDocumentRequest $request, DocumentCiteService $citeService): RedirectResponse
    {
        $user = $request->user()->load('office.institution');
        if (! $user->office || ! $user->office->active || ! $user->office->institution?->active) {
            return redirect()->route('correspondencia.dashboard')->with('error', 'Tu usuario necesita una oficina institucional activa. Solicita al administrador que revise tu asignación antes de crear un documento.');
        }
        $type = DocumentType::query()->where('active', true)->findOrFail($request->integer('document_type_id'));
        if (! $user->is_admin && ! $user->permittedDocumentTypes()->whereKey($type->id)->exists()) {
            throw ValidationException::withMessages(['document_type_id' => 'No tiene autorización para crear este tipo de documento.']);
        }
        $recipient = User::query()->where('active', true)->documentaryWorkers()->whereKeyNot($user->id)->findOrFail($request->integer('recipient_user_id'));
        $via = $request->filled('via_user_id') ? User::query()->where('active', true)->documentaryWorkers()->findOrFail($request->integer('via_user_id')) : null;
        $via2 = $request->filled('via2_user_id') ? User::query()->where('active', true)->documentaryWorkers()->findOrFail($request->integer('via2_user_id')) : null;
        $date = Carbon::parse($request->input('document_date'));
        $responseDerivation = $request->filled('response_derivation_id')
            ? DocumentDerivation::query()->where('derived_to', $user->id)->whereIn('status', ['in_progress', 'responded'])->findOrFail($request->integer('response_derivation_id'))
            : null;
        if ($responseDerivation) {
            if ($responseDerivation->created_by !== $recipient->id) {
                throw ValidationException::withMessages(['recipient_user_id' => 'El destinatario de la respuesta debe ser el remitente de la derivación original.']);
            }
        }

        $document = DB::connection('correspondencia')->transaction(function () use ($request, $user, $type, $recipient, $via, $via2, $date, $citeService, $responseDerivation): Document {
            if ($type->has_own_cite) {
                $cite = $request->string('own_cite')->trim()->toString();
                $number = null;
            } else {
                [$cite, $number] = $citeService->next($type, $user->office, $user, $date->year, $date->month);
            }

            $document = Document::create(array_merge($request->safe()->except(['own_cite', 'response_derivation_id']), [
                'office_id' => $user->office_id,
                'created_by' => $user->id,
                'recipient_user_id' => $recipient->id,
                'recipient_name' => $recipient->name,
                'recipient_job_title' => $recipient->job_title,
                'via_user_id' => $via?->id,
                'via_name' => $via?->name,
                'via_job_title' => $via?->job_title,
                'via2_user_id' => $via2?->id,
                'via2_name' => $via2?->name,
                'via2_job_title' => $via2?->job_title,
                'sequence_number' => $number,
                'cite' => $cite,
                'status' => 'draft',
            ]));

            if ($responseDerivation) {
                $lockedDerivation = DocumentDerivation::query()->whereKey($responseDerivation->id)->lockForUpdate()->firstOrFail();
                if ($lockedDerivation->response_document_id) {
                    throw ValidationException::withMessages(['response_derivation_id' => 'La derivación ya tiene un documento de respuesta.']);
                }
                $lockedDerivation->update(['response_document_id' => $document->id]);
            }

            return $document;
        }, 3);

        $this->auditDocument($request, $document, 'document_created', ['after' => ['cite' => $document->cite, 'reference' => $document->reference, 'recipient' => $document->recipient_name]]);

        return redirect()->route('correspondencia.documents.compose', $document)->with('success', 'Datos registrados. CITE asignado: '.$document->cite.'. Ahora elabore el contenido.');
    }

    public function compose(Document $document): View|RedirectResponse
    {
        $this->authorizeOwner($document);
        if ($document->externalCorrespondence()->exists()) return $this->externalDocumentResponse($document);
        if ($document->status === 'routed') return $this->lockedDocumentResponse($document);
        return view('correspondencia.documents.compose', ['document' => $document->load(['type', 'office.institution', 'recipient.office.institution', 'files', 'routeSheet'])]);
    }

    public function editMetadata(Document $document): View|RedirectResponse
    {
        $this->authorizeOwner($document);
        if ($document->externalCorrespondence()->exists()) return $this->externalDocumentResponse($document);
        if ($document->status === 'routed') return $this->lockedDocumentResponse($document);
        return view('correspondencia.documents.edit-metadata', [
            'document' => $document->load(['type', 'office.institution', 'routeSheet']),
            'workers' => User::query()->where('active', true)->documentaryWorkers()->with('office.institution')->orderBy('name')->get(),
        ]);
    }

    public function updateMetadata(UpdateDocumentMetadataRequest $request, Document $document): RedirectResponse
    {
        $this->authorizeOwner($document);
        if ($document->externalCorrespondence()->exists()) return $this->externalDocumentResponse($document);
        if ($document->status === 'routed') return $this->lockedDocumentResponse($document);
        $recipient = User::query()->where('active', true)->documentaryWorkers()->findOrFail($request->integer('recipient_user_id'));
        $via = $request->filled('via_user_id') ? User::query()->where('active', true)->documentaryWorkers()->findOrFail($request->integer('via_user_id')) : null;
        $via2 = $request->filled('via2_user_id') ? User::query()->where('active', true)->documentaryWorkers()->findOrFail($request->integer('via2_user_id')) : null;

        $before = $document->only(['recipient_name', 'recipient_job_title', 'via_name', 'via_job_title', 'via2_name', 'via2_job_title', 'reference', 'attachment_description', 'page_count', 'copy_to']);
        $document->update(array_merge($request->safe()->except(['recipient_user_id', 'via_user_id', 'via2_user_id']), [
            'recipient_user_id' => $recipient->id, 'recipient_name' => $recipient->name, 'recipient_job_title' => $recipient->job_title,
            'via_user_id' => $via?->id, 'via_name' => $via?->name, 'via_job_title' => $via?->job_title,
            'via2_user_id' => $via2?->id, 'via2_name' => $via2?->name, 'via2_job_title' => $via2?->job_title,
        ]));
        $this->auditDocument($request, $document, 'document_metadata_updated', ['before' => $before, 'after' => $document->fresh()->only(array_keys($before))]);

        return redirect()->route('correspondencia.documents.show', $document)->with('success', 'Datos del documento actualizados correctamente.');
    }

    public function saveComposition(ComposeDocumentRequest $request, Document $document, RichTextSanitizer $sanitizer, RouteNumberService $routes): RedirectResponse
    {
        $this->authorizeOwner($document);
        if ($document->externalCorrespondence()->exists()) return $this->externalDocumentResponse($document);
        if ($document->status === 'routed') return $this->lockedDocumentResponse($document);
        $content = $sanitizer->clean($request->input('content_html'));
        if (! $content) return back()->withErrors(['content_html' => 'Escriba el contenido del informe.'])->withInput();

        DB::connection('correspondencia')->transaction(function () use ($request, $document, $content, $routes): void {
            $locked = Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            $locked->update(['content_html' => $content, 'status' => $locked->status === 'routed' ? 'routed' : 'composed']);
            if ($request->boolean('create_route') && ! $locked->routeSheet()->exists()) {
                $institution = $locked->office()->with('institution')->firstOrFail()->institution;
                [$routeNumber, $number] = $routes->next($institution, $locked->document_date->year, 'internal');
                $locked->routeSheet()->create(['created_by' => $request->user()->id, 'sequence_number' => $number, 'route_number' => $routeNumber, 'kind' => 'internal', 'status' => 'created']);
            }
            $responseOrigin = DocumentDerivation::query()->where('response_document_id', $locked->id)->lockForUpdate()->first();
            if ($responseOrigin && $responseOrigin->status === 'in_progress') {
                $responseOrigin->update([
                    'status' => 'responded',
                    'final_response' => 'Respuesta formal registrada mediante el documento '.$locked->cite.'.',
                    'responded_at' => now(),
                    'responded_by' => $request->user()->id,
                ]);
            }
        }, 3);

        if ($request->hasFile('digital_file')) $this->attachFile($document, $request->file('digital_file'), $request->user()->id);
        $this->auditDocument($request, $document, 'document_composition_saved', ['after' => ['status' => $document->fresh()->status, 'route_number' => $document->routeSheet?->route_number]]);
        return redirect()->route('correspondencia.documents.show', $document)->with('success', 'Contenido guardado correctamente.');
    }

    public function show(Document $document): View
    {
        $this->authorizeDocumentAccess($document);
        $user = request()->user();
        return view('correspondencia.documents.show', [
            'document' => $document->load(['type', 'office.institution', 'creator', 'recipient', 'files', 'routeSheet.identifiers', 'derivations.target.office', 'derivations.targetOffice', 'derivations.creator', 'derivations.responseDocument', 'responseOrigin.document', 'externalCorrespondence.registrar']),
            'derivationTargets' => User::query()->where('active', true)->documentaryWorkers()->whereNotNull('office_id')->whereKeyNot(request()->user()->id)->with('office.institution')->orderBy('name')->get(),
            'derivationActions' => StoreDocumentDerivationRequest::ACTIONS,
            'canDerive' => $user->is_admin || $document->created_by === $user->id
                || $document->derivations()->where('derived_to', $user->id)->whereIn('status', ['pending', 'in_progress'])->exists(),
            'archiveRecord' => DocumentArchive::query()->where('user_id', $user->id)->where('document_id', $document->id)->whereNull('unarchived_at')->first(),
            'archiveFolders' => DocumentFolder::query()->where('user_id', $user->id)->orderBy('name')->get(),
            'pendingArchiveDerivation' => $document->derivations()->where('derived_to', $user->id)->where('status', 'concluded')->latest()->first(),
            'canArchive' => $user->is_admin || $document->created_by === $user->id
                || $document->derivations()->where('derived_to', $user->id)->where('status', 'concluded')->exists(),
            'workflowDerivation' => $document->derivations()->with('responseDocument')->where('derived_to', $user->id)->whereIn('status', ['pending', 'in_progress', 'responded', 'concluded', 'archived'])->latest()->first(),
        ]);
    }

    public function upload(UploadDocumentFileRequest $request, Document $document): RedirectResponse
    {
        $this->authorizeOwner($document);
        if ($document->externalCorrespondence()->exists()) return $this->externalDocumentResponse($document);
        if ($document->status === 'routed') return $this->lockedDocumentResponse($document);
        $this->attachFile($document, $request->file('digital_file'), $request->user()->id);
        $this->auditDocument($request, $document, 'document_file_uploaded', ['after' => ['file_name' => $request->file('digital_file')->getClientOriginalName()]]);
        return back()->with('success', 'Archivo digital cargado correctamente.');
    }

    public function download(Document $document, int $file)
    {
        $this->authorizeDocumentAccess($document);
        $attachment = $document->files()->findOrFail($file);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);
        return Storage::disk('local')->download($attachment->path, $attachment->original_name, ['Content-Type' => $attachment->mime_type]);
    }

    public function word(Request $request, Document $document, DocxTemplateRenderer $renderer): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeDocumentAccess($document);

        try {
            $path = $renderer->generate($document);
        } catch (RuntimeException $exception) {
            return redirect()->route('correspondencia.documents.show', $document)->with('error', $exception->getMessage());
        }

        $this->auditDocument($request, $document, 'document_word_generated', [
            'after' => ['template' => $document->via_name && $document->type->route_template_path ? 'route' : 'main'],
        ]);

        return response()->download($path, $renderer->downloadName($document), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    private function attachFile(Document $document, $file, int $userId): void
    {
        $path = $file->store('correspondencia/documents/'.$document->id, 'local');
        try {
            $document->files()->create(['uploaded_by' => $userId, 'original_name' => $file->getClientOriginalName(), 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    private function lockedDocumentResponse(Document $document): RedirectResponse
    {
        return redirect()->route('correspondencia.documents.show', $document)->with('error', 'El documento está derivado y su edición se encuentra bloqueada. Cancele la derivación oficial para volver a editarlo.');
    }

    private function externalDocumentResponse(Document $document): RedirectResponse
    {
        $external = $document->externalCorrespondence()->firstOrFail();
        if (request()->user()->can('correspondencia.manage-external-correspondence')) {
            return redirect()->route($external->status === 'pending' ? 'correspondencia.external.edit' : 'correspondencia.external.show', $external)
                ->with('error', $external->status === 'pending' ? 'Los datos de correspondencia externa se editan desde Ventanilla.' : 'La recepción externa está bloqueada después del despacho.');
        }

        return redirect()->route('correspondencia.documents.show', $document)->with('error', 'Los datos de recepción externa son administrados por Ventanilla.');
    }

    private function authorizeOwner(Document $document): void
    {
        abort_unless(request()->user()->is_admin || $document->created_by === request()->user()->id, 403);
    }

    private function authorizeDocumentAccess(Document $document): void
    {
        $user = request()->user();
        $hasAccess = $user->is_admin || $document->created_by === $user->id
            || $document->derivations()->where(fn (Builder $query) => $query->where('derived_to', $user->id)->orWhere('created_by', $user->id))->exists()
            || $document->responseOrigin()->where('created_by', $user->id)->exists()
            || $document->archives()->where('user_id', $user->id)->whereNull('unarchived_at')->exists();
        abort_unless($hasAccess, 403);
    }

    private function auditDocument(Request $request, Document $document, string $action, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'document_id' => $document->id, 'action' => $action, 'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null, 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
