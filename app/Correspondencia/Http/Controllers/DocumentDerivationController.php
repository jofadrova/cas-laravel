<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Http\Requests\StoreDocumentDerivationRequest;
use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentDerivationController extends Controller
{
    public function inbox(Request $request): View
    {
        return $this->tray($request, 'sent');
    }

    public function pending(Request $request): View
    {
        return $this->tray($request, 'workflow');
    }

    public function sent(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'type' => ['nullable', 'in:official,copy'], 'priority' => ['nullable', 'in:urgent']]);
        $base = DocumentDerivation::query()->where('created_by', $request->user()->id)->whereIn('status', ['sent', 'pending', 'in_progress', 'responded', 'concluded', 'forwarded', 'archived']);
        $counts = [
            'total' => (clone $base)->count(),
            'official' => (clone $base)->where('type', 'official')->count(),
            'copy' => (clone $base)->where('type', 'copy')->count(),
            'urgent' => (clone $base)->where('urgent', true)->count(),
        ];
        $derivations = $base
            ->with(['document.type', 'document.routeSheet', 'target.office', 'responseDocument'])
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when(($filters['priority'] ?? null) === 'urgent', fn ($query) => $query->where('urgent', true))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->whereHas('document', fn ($documents) => $documents->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%'))
                        ->orWhere('recipient_name', 'like', '%'.$search.'%')
                        ->orWhereHas('target', fn ($targets) => $targets->where('name', 'like', '%'.$search.'%'));
                });
            })->latest()->paginate(15)->withQueryString();

        return view('correspondencia.documents.sent', compact('derivations', 'counts', 'filters'));
    }

    public function store(StoreDocumentDerivationRequest $request, Document $document): RedirectResponse
    {
        if ($document->externalCorrespondence()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['derivation' => 'La correspondencia externa debe despacharse desde el módulo de Ventanilla.']);
        }
        $canDerive = $request->user()->is_admin || $document->created_by === $request->user()->id
            || $document->derivations()->where('derived_to', $request->user()->id)->whereIn('status', ['pending', 'in_progress'])->exists();
        abort_unless($canDerive, 403);
        $sender = $request->user()->loadMissing('office.institution');
        $target = User::query()->where('active', true)->documentaryWorkers()->whereNotNull('office_id')->with('office.institution')->findOrFail($request->integer('derived_to'));
        if (! $document->routeSheet()->exists()) throw ValidationException::withMessages(['derivation' => 'Debe crear la hoja de ruta antes de derivar el documento.']);
        if ($target->is($request->user())) throw ValidationException::withMessages(['derived_to' => 'No puede derivar el documento a su propia cuenta.']);

        DB::connection('correspondencia')->transaction(function () use ($request, $document, $sender, $target): void {
            $locked = Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($request->input('type') === 'official' && $locked->derivations()->where('type', 'official')->where('status', 'sent')->exists()) {
                throw ValidationException::withMessages(['type' => 'Ya existe una derivación oficial activa. Cancélela antes de crear otra.']);
            }
            $locked->derivations()->create([
                'created_by' => $sender->id, 'source_office_id' => $sender->office_id,
                'sender_name' => $sender->name, 'sender_job_title' => $sender->job_title,
                'sender_office_name' => $sender->office?->name, 'sender_office_acronym' => $sender->office?->acronym,
                'sender_institution_name' => $sender->office?->institution?->name,
                'derived_to' => $target->id, 'recipient_name' => $target->name, 'recipient_job_title' => $target->job_title,
                'target_office_id' => $target->office_id, 'recipient_office_name' => $target->office?->name,
                'recipient_office_acronym' => $target->office?->acronym, 'recipient_institution_name' => $target->office?->institution?->name,
                'type' => $request->input('type'), 'action' => $request->input('action'), 'instructions' => $request->input('instructions'),
                'urgent' => $request->boolean('urgent'), 'response_due_at' => $request->input('response_due_at'), 'status' => 'sent',
            ]);
            if ($request->input('type') === 'official') {
                $locked->derivations()->where('derived_to', $request->user()->id)->whereIn('status', ['pending', 'in_progress'])->update(['status' => 'forwarded']);
                $locked->update(['status' => 'routed']);
            }
        }, 3);

        $this->audit($request, $document, 'document_derivation_created', ['recipient' => $target->name, 'type' => $request->input('type'), 'urgent' => $request->boolean('urgent'), 'due_at' => $request->input('response_due_at')]);

        return back()->with('success', 'Documento derivado correctamente a '.$target->name.'.');
    }

    public function receive(Request $request, Document $document, DocumentDerivation $derivation): RedirectResponse
    {
        $validated = $request->validate(['intent' => ['required', 'in:receive,receive_and_forward']]);
        abort_unless($derivation->document_id === $document->id && $derivation->derived_to === $request->user()->id, 403);

        DB::connection('correspondencia')->transaction(function () use ($derivation, $request): void {
            $locked = DocumentDerivation::query()->whereKey($derivation->id)->lockForUpdate()->firstOrFail();
            if ($locked->derived_to !== $request->user()->id) abort(403);
            if ($locked->status !== 'sent') throw ValidationException::withMessages(['receipt' => 'Esta derivación ya fue recibida o procesada.']);
            $locked->update(['status' => 'pending', 'received_at' => now(), 'received_by' => $request->user()->id]);
        });

        $this->audit($request, $document, 'document_derivation_received', ['derivation_id' => $derivation->id, 'intent' => $validated['intent']]);

        if ($validated['intent'] === 'receive_and_forward') {
            return redirect()->route('correspondencia.documents.show', $document)->withFragment('derivacion')->with('success', 'Documento recibido. Complete ahora la nueva derivación.');
        }

        return redirect()->route('correspondencia.pending')->with('success', 'Documento recibido y enviado a la bandeja de pendientes.');
    }

    public function attend(Request $request, Document $document, DocumentDerivation $derivation): RedirectResponse
    {
        $this->authorizeRecipient($request, $document, $derivation);

        DB::connection('correspondencia')->transaction(function () use ($request, $derivation): void {
            $locked = DocumentDerivation::query()->whereKey($derivation->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['workflow' => 'La derivación ya no se encuentra pendiente.']);
            }
            $locked->update(['status' => 'in_progress', 'attended_at' => now(), 'attended_by' => $request->user()->id]);
        }, 3);

        $this->audit($request, $document, 'document_attention_started', ['derivation_id' => $derivation->id]);

        return redirect()->route('correspondencia.documents.show', $document)->withFragment('atencion')->with('success', 'Atención iniciada. Registre el proveído final o genere un documento de respuesta.');
    }

    public function respond(Request $request, Document $document, DocumentDerivation $derivation): RedirectResponse
    {
        $this->authorizeRecipient($request, $document, $derivation);
        $validated = $request->validate([
            'final_response' => ['required', 'string', 'max:5000'],
        ], [
            'final_response.required' => 'Registre la respuesta o proveído final.',
            'final_response.max' => 'La respuesta no puede superar 5000 caracteres.',
        ]);

        DB::connection('correspondencia')->transaction(function () use ($request, $derivation, $validated): void {
            $locked = DocumentDerivation::query()->whereKey($derivation->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'in_progress') {
                throw ValidationException::withMessages(['workflow' => 'La respuesta solo puede registrarse mientras el trámite está en atención.']);
            }
            $locked->update([
                'status' => 'responded',
                'final_response' => trim($validated['final_response']),
                'responded_at' => now(),
                'responded_by' => $request->user()->id,
            ]);
        }, 3);

        $this->audit($request, $document, 'document_response_registered', ['derivation_id' => $derivation->id]);

        return back()->withFragment('atencion')->with('success', 'Respuesta final registrada. El trámite ya puede concluirse.');
    }

    public function conclude(Request $request, Document $document, DocumentDerivation $derivation): RedirectResponse
    {
        $this->authorizeRecipient($request, $document, $derivation);

        DB::connection('correspondencia')->transaction(function () use ($request, $derivation): void {
            $locked = DocumentDerivation::query()->whereKey($derivation->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'responded' || (! $locked->final_response && ! $locked->response_document_id)) {
                throw ValidationException::withMessages(['workflow' => 'Debe registrar una respuesta antes de concluir el trámite.']);
            }
            $locked->update(['status' => 'concluded', 'concluded_at' => now(), 'concluded_by' => $request->user()->id]);
        }, 3);

        $this->audit($request, $document, 'document_concluded', ['derivation_id' => $derivation->id]);

        return back()->withFragment('atencion')->with('success', 'Trámite concluido. Ahora puede archivarlo.');
    }

    public function cancel(Request $request, Document $document, DocumentDerivation $derivation): RedirectResponse
    {
        abort_unless($request->user()->is_admin || $derivation->created_by === $request->user()->id, 403);
        abort_unless($derivation->document_id === $document->id, 404);
        if ($derivation->status !== 'sent') return back()->with('error', 'La derivación ya fue recibida y no puede cancelarse.');
        $wasOfficial = $derivation->type === 'official';

        DB::connection('correspondencia')->transaction(function () use ($document, $derivation): void {
            $lockedDocument = Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            $lockedDerivation = DocumentDerivation::query()->whereKey($derivation->id)->where('document_id', $document->id)->lockForUpdate()->firstOrFail();
            $wasOfficial = $lockedDerivation->type === 'official';
            $lockedDerivation->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => request()->user()->id]);

            if ($wasOfficial) {
                $hasOfficial = $lockedDocument->derivations()->where('type', 'official')->where('status', 'sent')->exists();
                $lockedDocument->update(['status' => $hasOfficial ? 'routed' : ($lockedDocument->content_html ? 'composed' : 'draft')]);
                if (! $hasOfficial) {
                    $lockedDocument->externalCorrespondence()->where('status', 'sent')->update(['status' => 'pending', 'dispatched_at' => null, 'dispatched_by' => null]);
                    if ($lockedDocument->externalCorrespondence()->exists()) {
                        $lockedDocument->update(['status' => 'composed']);
                    }
                }
            }
        });

        $this->audit($request, $document, 'document_derivation_cancelled', ['derivation_id' => $derivation->id, 'type' => $derivation->type]);

        $message = $wasOfficial
            ? 'Derivación oficial cancelada. El documento regresó a su estado anterior y el movimiento permanece en el historial.'
            : 'Derivación de copia cancelada. El movimiento permanece en el historial.';

        return back()->with('success', $message);
    }

    private function tray(Request $request, string $status): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'type' => ['nullable', 'in:official,copy'], 'workflow_status' => ['nullable', 'in:pending,in_progress,responded,concluded'], 'priority' => ['nullable', 'in:urgent,overdue,due_soon']]);
        $base = DocumentDerivation::query()->where('derived_to', $request->user()->id);
        $status === 'sent'
            ? $base->where('status', 'sent')
            : $base->whereIn('status', ['pending', 'in_progress', 'responded', 'concluded']);
        $countBase = clone $base;
        $derivations = (clone $base)
            ->with(['document.type', 'document.routeSheet', 'document.creator.office', 'creator.office', 'responseDocument'])
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($status !== 'sent' ? ($filters['workflow_status'] ?? null) : null, fn ($query, string $workflowStatus) => $query->where('status', $workflowStatus))
            ->when($filters['priority'] ?? null, function ($query, string $priority): void {
                if ($priority === 'urgent') $query->where('urgent', true);
                if ($priority === 'overdue') $query->whereDate('response_due_at', '<', today());
                if ($priority === 'due_soon') $query->whereBetween('response_due_at', [today(), today()->addDays(3)]);
            })
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->whereHas('document', fn ($documents) => $documents->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%'))
                        ->orWhere('sender_name', 'like', '%'.$search.'%')
                        ->orWhereHas('creator', fn ($creators) => $creators->where('name', 'like', '%'.$search.'%'));
                });
            })->latest()->paginate(12)->withQueryString();
        $counts = [
            'total' => (clone $countBase)->count(),
            'official' => (clone $countBase)->where('type', 'official')->count(),
            'copy' => (clone $countBase)->where('type', 'copy')->count(),
            'urgent' => (clone $countBase)->where('urgent', true)->count(),
            'pending' => (clone $countBase)->where('status', 'pending')->count(),
            'in_progress' => (clone $countBase)->where('status', 'in_progress')->count(),
            'responded' => (clone $countBase)->where('status', 'responded')->count(),
            'concluded' => (clone $countBase)->where('status', 'concluded')->count(),
        ];

        return view('correspondencia.documents.tray', compact('derivations', 'counts', 'filters', 'status'));
    }

    private function authorizeRecipient(Request $request, Document $document, DocumentDerivation $derivation): void
    {
        abort_unless($derivation->document_id === $document->id && $derivation->derived_to === $request->user()->id, 403);
    }

    private function audit(Request $request, Document $document, string $action, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'document_id' => $document->id, 'action' => $action, 'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null, 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
