<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentRoute;
use App\Correspondencia\Models\DocumentRouteIdentifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'priority' => ['nullable', 'in:urgent,normal'],
            'status' => ['nullable', 'in:sent,pending,in_progress,responded,concluded,forwarded,archived,cancelled'],
        ]);
        $user = $request->user();
        $query = DocumentRoute::query()->with(['document.type', 'document.office', 'document.creator', 'identifiers'])->withCount('derivations');
        $query->whereHas('document', function (Builder $documents) use ($user): void {
            if (! $user->is_admin) {
                $documents->where(fn (Builder $scope) => $scope->where('created_by', $user->id)
                    ->orWhereHas('derivations', fn (Builder $moves) => $moves->where(fn (Builder $parties) => $parties->where('created_by', $user->id)->orWhere('derived_to', $user->id)))
                    ->orWhereHas('archives', fn (Builder $archives) => $archives->where('user_id', $user->id)));
            }
        });
        $query->when($filters['q'] ?? null, fn (Builder $routes, string $search) => $routes->where(fn (Builder $nested) => $nested->where('route_number', 'like', '%'.$search.'%')->orWhereHas('identifiers', fn (Builder $ids) => $ids->where('identifier', 'like', '%'.$search.'%'))->orWhereHas('document', fn (Builder $documents) => $documents->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%'))))
            ->when($filters['priority'] ?? null, fn (Builder $routes, string $priority) => $routes->whereHas('derivations', fn (Builder $moves) => $moves->where('urgent', $priority === 'urgent')))
            ->when($filters['status'] ?? null, fn (Builder $routes, string $status) => $routes->whereHas('derivations', fn (Builder $moves) => $moves->where('status', $status)));

        $routes = $query->latest()->paginate(20)->withQueryString();
        return view('correspondencia.tracking.index', compact('routes', 'filters'));
    }

    public function show(Request $request, Document $document): View
    {
        $this->authorizeAccess($request, $document);
        $document->load(['type', 'office.institution', 'creator', 'routeSheet.identifiers.registrar', 'derivations.responseDocument', 'archives.user.office', 'archives.folder']);
        abort_unless($document->routeSheet, 404);

        $events = collect([[
            'at' => $document->created_at, 'kind' => 'emission', 'title' => 'Documento emitido',
            'detail' => $document->cite.' · '.$document->reference,
            'person' => $document->creator->name, 'office' => $document->office->name,
        ]]);
        foreach ($document->derivations as $move) {
            $events->push(['at' => $move->created_at, 'kind' => 'sent', 'title' => 'Derivación emitida', 'detail' => $move->action.' · '.$move->instructions, 'person' => $move->sender_display_name.' → '.$move->recipient_display_name, 'office' => $move->sender_display_office.' → '.$move->recipient_display_office, 'due' => $move->response_due_at, 'urgent' => $move->urgent]);
            if ($move->received_at) $events->push(['at' => $move->received_at, 'kind' => 'received', 'title' => 'Documento recibido', 'detail' => 'Recepción confirmada por el destinatario.', 'person' => $move->recipient_display_name, 'office' => $move->recipient_display_office]);
            if ($move->attended_at) $events->push(['at' => $move->attended_at, 'kind' => 'attention', 'title' => 'Atención iniciada', 'detail' => 'El trámite pasó a atención.', 'person' => $move->recipient_display_name, 'office' => $move->recipient_display_office]);
            if ($move->responded_at) $events->push(['at' => $move->responded_at, 'kind' => 'response', 'title' => 'Respuesta registrada', 'detail' => $move->final_response ?: 'Se generó el documento de respuesta '.$move->responseDocument?->cite.'.', 'person' => $move->recipient_display_name, 'office' => $move->recipient_display_office]);
            if ($move->concluded_at) $events->push(['at' => $move->concluded_at, 'kind' => 'concluded', 'title' => 'Trámite concluido', 'detail' => 'La atención fue cerrada.', 'person' => $move->recipient_display_name, 'office' => $move->recipient_display_office]);
            if ($move->cancelled_at) $events->push(['at' => $move->cancelled_at, 'kind' => 'cancelled', 'title' => 'Derivación cancelada', 'detail' => 'El envío fue cancelado antes de su recepción.', 'person' => $move->sender_display_name, 'office' => $move->sender_display_office]);
        }
        foreach ($document->archives as $archive) {
            $events->push(['at' => $archive->archived_at, 'kind' => 'archived', 'title' => 'Documento archivado', 'detail' => $archive->folder?->name ?: 'Archivo sin carpeta', 'person' => $archive->user?->name ?: 'Usuario no disponible', 'office' => $archive->user?->office?->name ?: 'Oficina no disponible']);
            if ($archive->unarchived_at) $events->push(['at' => $archive->unarchived_at, 'kind' => 'restored', 'title' => 'Documento desarchivado', 'detail' => 'El documento volvió a la bandeja activa.', 'person' => $archive->user?->name ?: 'Usuario no disponible', 'office' => $archive->user?->office?->name ?: 'Oficina no disponible']);
        }

        return view('correspondencia.tracking.show', ['document' => $document, 'events' => $events->sortBy('at')->values()]);
    }

    public function storeIdentifier(Request $request, Document $document): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);
        $route = $document->routeSheet()->firstOrFail();
        $request->merge(['kind' => mb_strtoupper(trim((string) $request->input('kind'))), 'identifier' => mb_strtoupper(trim((string) $request->input('identifier')))]);
        $validated = $request->validate([
            'kind' => ['required', 'in:NUR,NURI'],
            'identifier' => ['required', 'string', 'max:100', Rule::unique('correspondencia.document_route_identifiers')->where('kind', $request->input('kind'))],
            'issued_at' => ['nullable', 'date'],
        ]);
        $identifier = $route->identifiers()->create($validated + ['source' => 'legacy', 'registered_by' => $request->user()->id]);
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'document_id' => $document->id, 'action' => 'legacy_route_identifier_registered', 'changes' => json_encode(['kind' => $identifier->kind, 'identifier' => $identifier->identifier], JSON_UNESCAPED_UNICODE), 'ip_address' => $request->ip(), 'created_at' => now()]);
        return back()->with('success', 'Identificador histórico registrado.');
    }

    public function destroyIdentifier(Request $request, Document $document, DocumentRouteIdentifier $identifier): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);
        abort_unless($identifier->document_route_id === $document->routeSheet()->value('id'), 404);
        $identifier->delete();
        return back()->with('success', 'Identificador histórico eliminado.');
    }

    private function authorizeAccess(Request $request, Document $document): void
    {
        $user = $request->user();
        abort_unless($user->is_admin || $document->created_by === $user->id
            || $document->derivations()->where(fn (Builder $q) => $q->where('created_by', $user->id)->orWhere('derived_to', $user->id))->exists()
            || $document->archives()->where('user_id', $user->id)->exists(), 403);
    }
}
