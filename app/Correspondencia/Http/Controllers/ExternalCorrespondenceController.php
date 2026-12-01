<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Http\Requests\ExternalCorrespondenceRequest;
use App\Correspondencia\Http\Requests\StoreDocumentDerivationRequest;
use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\ExternalCorrespondence;
use App\Correspondencia\Models\User;
use App\Correspondencia\Services\RouteNumberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExternalCorrespondenceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeModule($request);
        $base = ExternalCorrespondence::query();
        $metrics = [
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->where('status', 'pending')->count(),
            'sent' => (clone $base)->where('status', 'sent')->count(),
            'today' => (clone $base)->whereDate('received_at', today())->count(),
        ];
        $recent = $base->with(['document.type', 'document.routeSheet', 'document.recipient', 'registrar'])
            ->latest('received_at')->limit(8)->get();

        return view('correspondencia.external.index', compact('metrics', 'recent'));
    }

    public function create(Request $request): View
    {
        $this->authorizeModule($request);

        return view('correspondencia.external.create', $this->formData($request));
    }

    public function store(ExternalCorrespondenceRequest $request, RouteNumberService $routeNumbers): RedirectResponse
    {
        $user = $request->user()->load('office.institution');
        if (! $user->office || ! $user->office->active || ! $user->office->institution?->active) {
            return redirect()->route('correspondencia.dashboard')->with('error', 'Tu usuario necesita una oficina institucional activa. Solicita al administrador que revise tu asignación antes de registrar correspondencia externa.');
        }
        $type = DocumentType::query()->where('active', true)->findOrFail($request->integer('document_type_id'));
        $recipient = User::query()->where('active', true)->documentaryWorkers()->whereNotNull('office_id')->with('office')->findOrFail($request->integer('recipient_user_id'));
        $receivedAt = Carbon::parse($request->input('received_at'));

        $external = DB::connection('correspondencia')->transaction(function () use ($request, $routeNumbers, $user, $type, $recipient, $receivedAt): ExternalCorrespondence {
            [$routeNumber, $routeSequence] = $routeNumbers->next($user->office->institution, $receivedAt->year, 'external');
            $document = Document::create([
                'document_type_id' => $type->id,
                'office_id' => $user->office_id,
                'created_by' => $user->id,
                'recipient_user_id' => $recipient->id,
                'cite' => 'EXT-'.$routeNumber,
                'document_date' => $request->input('external_document_date') ?: $receivedAt->toDateString(),
                'recipient_name' => $recipient->name,
                'recipient_job_title' => $recipient->job_title,
                'reference' => $request->input('reference'),
                'attachment_description' => $request->input('attachment_description'),
                'page_count' => $request->input('page_count'),
                'notes' => $request->input('notes'),
                'status' => 'composed',
            ]);
            $document->routeSheet()->create([
                'created_by' => $user->id,
                'sequence_number' => $routeSequence,
                'route_number' => $routeNumber,
                'kind' => 'external',
                'status' => 'created',
            ]);
            $external = $document->externalCorrespondence()->create([
                'registered_by' => $user->id,
                'external_cite' => $request->input('external_cite'),
                'external_document_date' => $request->input('external_document_date'),
                'sender_name' => $request->input('sender_name'),
                'sender_job_title' => $request->input('sender_job_title'),
                'sender_organization' => $request->input('sender_organization'),
                'origin' => $request->input('origin'),
                'sender_contact' => $request->input('sender_contact'),
                'received_at' => $receivedAt,
                'status' => 'pending',
            ]);
            $this->attachFiles($document, $request->file('digital_files', []), $user->id);

            return $external;
        }, 3);

        return redirect()->route('correspondencia.external.show', $external)->with('success', 'Correspondencia externa registrada. Hoja de ruta asignada: '.$external->document->routeSheet->route_number.'.');
    }

    public function pending(Request $request): View
    {
        return $this->tray($request, 'pending');
    }

    public function received(Request $request): View
    {
        return $this->tray($request, 'received');
    }

    public function sent(Request $request): View
    {
        return $this->tray($request, 'sent');
    }

    public function show(Request $request, ExternalCorrespondence $external): View
    {
        $this->authorizeModule($request);
        $external->load(['document.type', 'document.office.institution', 'document.recipient.office', 'document.routeSheet', 'document.files', 'document.derivations.target.office', 'registrar', 'updater', 'dispatcher']);

        return view('correspondencia.external.show', ['external' => $external, 'actions' => StoreDocumentDerivationRequest::ACTIONS]);
    }

    public function edit(Request $request, ExternalCorrespondence $external): View|RedirectResponse
    {
        $this->authorizeModule($request);
        if ($external->status !== 'pending') {
            return redirect()->route('correspondencia.external.show', $external)->with('error', 'La recepción ya fue despachada y sus datos están bloqueados.');
        }
        $external->load(['document.type', 'document.recipient', 'document.files', 'document.routeSheet']);

        return view('correspondencia.external.edit', $this->formData($request) + ['external' => $external]);
    }

    public function update(ExternalCorrespondenceRequest $request, ExternalCorrespondence $external): RedirectResponse
    {
        if ($external->status !== 'pending') {
            return redirect()->route('correspondencia.external.show', $external)->with('error', 'La recepción ya fue despachada y no puede modificarse.');
        }
        $type = DocumentType::query()->where('active', true)->findOrFail($request->integer('document_type_id'));
        $recipient = User::query()->where('active', true)->documentaryWorkers()->whereNotNull('office_id')->findOrFail($request->integer('recipient_user_id'));

        DB::connection('correspondencia')->transaction(function () use ($request, $external, $type, $recipient): void {
            $locked = ExternalCorrespondence::query()->whereKey($external->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['external' => 'La recepción fue despachada mientras se realizaba la edición.']);
            }
            $locked->document()->update([
                'document_type_id' => $type->id,
                'recipient_user_id' => $recipient->id,
                'document_date' => $request->input('external_document_date') ?: Carbon::parse($request->input('received_at'))->toDateString(),
                'recipient_name' => $recipient->name,
                'recipient_job_title' => $recipient->job_title,
                'reference' => $request->input('reference'),
                'attachment_description' => $request->input('attachment_description'),
                'page_count' => $request->input('page_count'),
                'notes' => $request->input('notes'),
            ]);
            $locked->update([
                'updated_by' => $request->user()->id,
                'external_cite' => $request->input('external_cite'),
                'external_document_date' => $request->input('external_document_date'),
                'sender_name' => $request->input('sender_name'),
                'sender_job_title' => $request->input('sender_job_title'),
                'sender_organization' => $request->input('sender_organization'),
                'origin' => $request->input('origin'),
                'sender_contact' => $request->input('sender_contact'),
                'received_at' => Carbon::parse($request->input('received_at')),
            ]);
            $this->attachFiles($locked->document, $request->file('digital_files', []), $request->user()->id);
        }, 3);

        return redirect()->route('correspondencia.external.show', $external)->with('success', 'Datos de recepción actualizados correctamente.');
    }

    public function dispatch(Request $request, ExternalCorrespondence $external): RedirectResponse
    {
        $this->authorizeModule($request);
        $validated = $request->validate([
            'action' => ['required', Rule::in(StoreDocumentDerivationRequest::ACTIONS)],
            'instructions' => ['required', 'string', 'max:2000'],
            'urgent' => ['nullable', 'boolean'],
            'response_due_at' => ['nullable', 'date', 'after_or_equal:today'],
        ], ['instructions.required' => 'Registre el proveído o instrucciones para el destinatario.']);
        $sender = $request->user()->loadMissing('office.institution');

        DB::connection('correspondencia')->transaction(function () use ($request, $external, $validated, $sender): void {
            $locked = ExternalCorrespondence::query()->whereKey($external->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['dispatch' => 'La correspondencia ya fue despachada.']);
            }
            $document = Document::query()->whereKey($locked->document_id)->lockForUpdate()->firstOrFail();
            $target = User::query()->where('active', true)->documentaryWorkers()->whereNotNull('office_id')->with('office.institution')->findOrFail($document->recipient_user_id);
            $document->derivations()->create([
                'created_by' => $sender->id,
                'source_office_id' => $sender->office_id,
                'sender_name' => $sender->name,
                'sender_job_title' => $sender->job_title,
                'sender_office_name' => $sender->office?->name,
                'sender_office_acronym' => $sender->office?->acronym,
                'sender_institution_name' => $sender->office?->institution?->name,
                'derived_to' => $target->id,
                'recipient_name' => $target->name,
                'recipient_job_title' => $target->job_title,
                'target_office_id' => $target->office_id,
                'recipient_office_name' => $target->office?->name,
                'recipient_office_acronym' => $target->office?->acronym,
                'recipient_institution_name' => $target->office?->institution?->name,
                'type' => 'official',
                'action' => $validated['action'],
                'instructions' => trim($validated['instructions']),
                'urgent' => $request->boolean('urgent'),
                'response_due_at' => $validated['response_due_at'] ?? null,
                'status' => 'sent',
            ]);
            $document->update(['status' => 'routed']);
            $locked->update(['status' => 'sent', 'dispatched_at' => now(), 'dispatched_by' => $sender->id]);
        }, 3);

        return redirect()->route('correspondencia.external.sent')->with('success', 'Correspondencia despachada. Ya se encuentra en la Bandeja de Entrada del destinatario.');
    }

    private function tray(Request $request, string $scope): View
    {
        $this->authorizeModule($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $base = ExternalCorrespondence::query();
        if ($scope !== 'received') {
            $base->where('status', $scope);
        }
        $records = $base->with(['document.type', 'document.routeSheet', 'document.recipient.office', 'document.derivations', 'registrar', 'dispatcher'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $nested) => $nested
                    ->where('external_cite', 'like', '%'.$search.'%')
                    ->orWhere('sender_name', 'like', '%'.$search.'%')
                    ->orWhere('sender_organization', 'like', '%'.$search.'%')
                    ->orWhereHas('document', fn (Builder $documents) => $documents->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%')));
            })
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('received_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('received_at', '<=', $to))
            ->latest('received_at')->paginate(15)->withQueryString();

        return view('correspondencia.external.tray', compact('records', 'scope', 'filters'));
    }

    private function formData(Request $request): array
    {
        return [
            'types' => DocumentType::query()->where('active', true)->orderBy('name')->get(),
            'recipients' => User::query()->where('active', true)->documentaryWorkers()->whereNotNull('office_id')->with('office.institution')->orderBy('name')->get(),
            'user' => $request->user()->loadMissing('office.institution'),
        ];
    }

    private function attachFiles(Document $document, array $files, int $userId): void
    {
        $stored = [];
        try {
            foreach ($files as $file) {
                $path = $file->store('correspondencia/documents/'.$document->id, 'local');
                $stored[] = $path;
                $document->files()->create(['uploaded_by' => $userId, 'original_name' => $file->getClientOriginalName(), 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
            }
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($stored);
            throw $exception;
        }
    }

    private function authorizeModule(Request $request): void
    {
        abort_unless($request->user()->can('correspondencia.manage-external-correspondence'), 403);
    }
}
