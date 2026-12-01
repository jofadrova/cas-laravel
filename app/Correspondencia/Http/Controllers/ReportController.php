<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\DocumentRoute;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const REPORTS = ['documents', 'received', 'sent', 'pending-users', 'pending-offices', 'movements', 'route-sheets', 'general', 'audit'];
    private const ACTIVE_STATUSES = ['pending', 'in_progress', 'responded', 'concluded'];

    public function index(Request $request): View
    {
        $metrics = [
            'documents' => DB::connection('correspondencia')->table('documents')->whereNull('deleted_at')->count(),
            'routes' => DB::connection('correspondencia')->table('document_routes')->count(),
            'movements' => DB::connection('correspondencia')->table('document_derivations')->count(),
            'pending' => DB::connection('correspondencia')->table('document_derivations')->whereIn('status', self::ACTIVE_STATUSES)->count(),
            'external' => DB::connection('correspondencia')->table('external_correspondences')->count(),
            'archived' => DB::connection('correspondencia')->table('document_archives')->whereNull('unarchived_at')->count(),
        ];
        $types = DocumentType::query()->withCount('documents')->orderByDesc('documents_count')->limit(8)->get();
        $offices = Office::query()->withCount('users')->orderByDesc('users_count')->limit(8)->get();

        return view('correspondencia.reports.index', compact('metrics', 'types', 'offices'));
    }

    public function documents(Request $request): View { return $this->render($request, 'documents'); }
    public function received(Request $request): View { return $this->render($request, 'received'); }
    public function sent(Request $request): View { return $this->render($request, 'sent'); }
    public function pendingUsers(Request $request): View { return $this->render($request, 'pending-users'); }
    public function pendingOffices(Request $request): View { return $this->render($request, 'pending-offices'); }
    public function movements(Request $request): View { return $this->render($request, 'movements'); }
    public function routeSheets(Request $request): View { return $this->render($request, 'route-sheets'); }
    public function general(Request $request): View { return $this->render($request, 'general'); }
    public function audit(Request $request): View { return $this->render($request, 'audit'); }

    public function custom(Request $request): View
    {
        $filters = $this->filters($request, true);
        if (empty($filters['base'])) {
            return view('correspondencia.reports.custom', $this->options() + ['filters' => $filters]);
        }
        $data = $this->build($filters['base'], $filters, true);
        $data['title'] = 'Reporte personalizado · '.$data['title'];
        $data['description'] = 'Resultado construido con los criterios seleccionados.';
        $data['custom'] = true;

        return view('correspondencia.reports.table', $data + $this->options() + ['filters' => $filters]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(in_array($report, self::REPORTS, true), 404);
        $filters = $this->filters($request);
        $data = $this->build($report, $filters, false);
        $filename = 'reporte-'.$report.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, array_values($data['columns']), ';');
            foreach ($data['rows'] as $row) {
                fputcsv($output, array_map(fn (string $key) => $row[$key] ?? '', array_keys($data['columns'])), ';');
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request, string $report): View
    {
        abort_unless(in_array($report, self::REPORTS, true), 404);
        $filters = $this->filters($request);
        $data = $this->build($report, $filters, false);

        return view('correspondencia.reports.print', $data + ['filters' => $filters]);
    }

    private function render(Request $request, string $report): View
    {
        $filters = $this->filters($request);

        return view('correspondencia.reports.table', $this->build($report, $filters, true) + $this->options() + ['filters' => $filters]);
    }

    private function build(string $report, array $filters, bool $paginate): array
    {
        return match ($report) {
            'documents' => $this->documentsReport($filters, $paginate),
            'received' => $this->correspondenceReport($filters, $paginate, true),
            'sent' => $this->correspondenceReport($filters, $paginate, false),
            'pending-users' => $this->pendingUsersReport($filters, $paginate),
            'pending-offices' => $this->pendingOfficesReport($filters, $paginate),
            'movements' => $this->movementsReport($filters, $paginate),
            'route-sheets' => $this->routeSheetsReport($filters, $paginate),
            'general' => $this->generalReport($filters, $paginate),
            'audit' => $this->auditReport($filters, $paginate),
            default => abort(404),
        };
    }

    private function documentsReport(array $filters, bool $paginate): array
    {
        $query = Document::query()->with(['type', 'office', 'creator', 'routeSheet', 'externalCorrespondence'])
            ->when($filters['document_type_id'] ?? null, fn (Builder $q, $id) => $q->where('document_type_id', $id))
            ->when($filters['office_id'] ?? null, fn (Builder $q, $id) => $q->where('office_id', $id))
            ->when($filters['user_id'] ?? null, fn (Builder $q, $id) => $q->where('created_by', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('document_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('document_date', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, $search) => $q->where(fn (Builder $n) => $n->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%')->orWhere('recipient_name', 'like', '%'.$search.'%')))
            ->latest('document_date');
        $map = fn (Document $d) => ['date' => $d->document_date->format('d/m/Y'), 'cite' => $d->externalCorrespondence?->external_cite ?: $d->cite, 'route' => $d->routeSheet?->route_number ?: '—', 'type' => $d->type->name, 'office' => $d->office->name, 'creator' => $d->creator->name, 'recipient' => $d->recipient_name, 'reference' => $d->reference, 'status' => $this->documentStatus($d->status), '_url' => route('correspondencia.documents.show', $d)];

        return $this->result('documents', 'Documentos generados', 'Documentos registrados por tipo, oficina, responsable y periodo.', ['date' => 'Fecha', 'cite' => 'CITE', 'route' => 'Hoja de ruta', 'type' => 'Tipo', 'office' => 'Oficina', 'creator' => 'Elaborado por', 'recipient' => 'Destinatario', 'reference' => 'Referencia', 'status' => 'Estado'], $query, $map, $paginate, ['q', 'dates', 'type', 'office', 'user', 'document-status']);
    }

    private function correspondenceReport(array $filters, bool $paginate, bool $received): array
    {
        $query = DocumentDerivation::query()->with(['document.type', 'document.routeSheet', 'creator', 'target', 'sourceOffice', 'targetOffice'])
            ->when($received, fn (Builder $q) => $q->whereNotNull('received_at'))
            ->when($filters['office_id'] ?? null, fn (Builder $q, $id) => $q->where($received ? 'target_office_id' : 'source_office_id', $id))
            ->when($filters['user_id'] ?? null, fn (Builder $q, $id) => $q->where($received ? 'derived_to' : 'created_by', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate($received ? 'received_at' : 'created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate($received ? 'received_at' : 'created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, $search) => $q->where(fn (Builder $n) => $n->where('sender_name', 'like', '%'.$search.'%')->orWhere('recipient_name', 'like', '%'.$search.'%')->orWhereHas('document', fn (Builder $d) => $d->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%'))))
            ->latest($received ? 'received_at' : 'created_at');
        $map = fn (DocumentDerivation $d) => ['date' => ($received ? $d->received_at : $d->created_at)?->format('d/m/Y H:i') ?: '—', 'route' => $d->document->routeSheet?->route_number ?: '—', 'cite' => $d->document->cite, 'sender' => $d->sender_display_name.' · '.$d->sender_display_office, 'recipient' => $d->recipient_display_name.' · '.$d->recipient_display_office, 'action' => $d->action, 'reference' => $d->document->reference, 'status' => $this->derivationStatus($d->status), '_url' => route('correspondencia.documents.show', $d->document)];

        return $this->result($received ? 'received' : 'sent', $received ? 'Correspondencia recibida' : 'Correspondencia enviada', $received ? 'Derivaciones recibidas por fecha, usuario y oficina.' : 'Derivaciones emitidas por fecha, usuario y oficina.', ['date' => $received ? 'Recepción' : 'Envío', 'route' => 'Hoja de ruta', 'cite' => 'CITE', 'sender' => 'Remitente', 'recipient' => 'Destinatario', 'action' => 'Acción', 'reference' => 'Referencia', 'status' => 'Estado'], $query, $map, $paginate, ['q', 'dates', 'office', 'user', 'derivation-status']);
    }

    private function pendingUsersReport(array $filters, bool $paginate): array
    {
        $query = DB::connection('correspondencia')->table('users')->join('document_derivations as d', function ($join): void {
            $join->on('d.derived_to', '=', 'users.id')->whereIn('d.status', self::ACTIVE_STATUSES);
        })->leftJoin('offices', 'offices.id', '=', 'users.office_id')
            ->when($filters['office_id'] ?? null, fn (QueryBuilder $q, $id) => $q->where('users.office_id', $id))
            ->when($filters['user_id'] ?? null, fn (QueryBuilder $q, $id) => $q->where('users.id', $id))
            ->when($filters['q'] ?? null, fn (QueryBuilder $q, $search) => $q->where(fn (QueryBuilder $n) => $n->where('users.name', 'like', '%'.$search.'%')->orWhere('offices.name', 'like', '%'.$search.'%')))
            ->when($filters['from'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('d.created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('d.created_at', '<=', $date))
            ->select('users.id', 'users.name', 'users.job_title', 'offices.name as office_name', DB::raw('COUNT(cice_d.id) as total'), DB::raw("SUM(CASE WHEN cice_d.status='pending' THEN 1 ELSE 0 END) as pending"), DB::raw("SUM(CASE WHEN cice_d.status='in_progress' THEN 1 ELSE 0 END) as in_progress"), DB::raw("SUM(CASE WHEN cice_d.urgent=1 THEN 1 ELSE 0 END) as urgent"), DB::raw('MIN(cice_d.response_due_at) as nearest_due'))
            ->groupBy('users.id', 'users.name', 'users.job_title', 'offices.name')->orderByDesc('total');
        $map = fn ($r) => ['user' => $r->name, 'job' => $r->job_title ?: '—', 'office' => $r->office_name ?: '—', 'total' => (string) $r->total, 'pending' => (string) $r->pending, 'progress' => (string) $r->in_progress, 'urgent' => (string) $r->urgent, 'due' => $r->nearest_due ? Carbon::parse($r->nearest_due)->format('d/m/Y') : '—'];

        return $this->result('pending-users', 'Pendientes por usuario', 'Carga activa de atención asignada a cada trabajador.', ['user' => 'Usuario', 'job' => 'Cargo', 'office' => 'Oficina', 'total' => 'Total', 'pending' => 'Pendientes', 'progress' => 'En atención', 'urgent' => 'Urgentes', 'due' => 'Próximo vencimiento'], $query, $map, $paginate, ['q', 'dates', 'office', 'user']);
    }

    private function pendingOfficesReport(array $filters, bool $paginate): array
    {
        $query = DB::connection('correspondencia')->table('offices')->join('users', 'users.office_id', '=', 'offices.id')->join('document_derivations as d', function ($join): void {
            $join->on('d.derived_to', '=', 'users.id')->whereIn('d.status', self::ACTIVE_STATUSES);
        })->leftJoin('institutions', 'institutions.id', '=', 'offices.institution_id')
            ->when($filters['office_id'] ?? null, fn (QueryBuilder $q, $id) => $q->where('offices.id', $id))
            ->when($filters['q'] ?? null, fn (QueryBuilder $q, $search) => $q->where('offices.name', 'like', '%'.$search.'%'))
            ->when($filters['from'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('d.created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('d.created_at', '<=', $date))
            ->select('offices.id', 'offices.name', 'institutions.name as institution_name', DB::raw('COUNT(cice_d.id) as total'), DB::raw('COUNT(DISTINCT cice_users.id) as responsible_users'), DB::raw("SUM(CASE WHEN cice_d.status='in_progress' THEN 1 ELSE 0 END) as in_progress"), DB::raw("SUM(CASE WHEN cice_d.urgent=1 THEN 1 ELSE 0 END) as urgent"), DB::raw("SUM(CASE WHEN cice_d.response_due_at < CURRENT_DATE THEN 1 ELSE 0 END) as overdue"))
            ->groupBy('offices.id', 'offices.name', 'institutions.name')->orderByDesc('total');
        $map = fn ($r) => ['office' => $r->name, 'institution' => $r->institution_name ?: '—', 'users' => (string) $r->responsible_users, 'total' => (string) $r->total, 'progress' => (string) $r->in_progress, 'urgent' => (string) $r->urgent, 'overdue' => (string) $r->overdue];

        return $this->result('pending-offices', 'Pendientes por oficina', 'Carga pendiente consolidada por dependencia institucional.', ['office' => 'Oficina', 'institution' => 'Institución', 'users' => 'Responsables', 'total' => 'Total', 'progress' => 'En atención', 'urgent' => 'Urgentes', 'overdue' => 'Vencidos'], $query, $map, $paginate, ['q', 'dates', 'office']);
    }

    private function movementsReport(array $filters, bool $paginate): array
    {
        $query = DocumentDerivation::query()->with(['document.routeSheet', 'sourceOffice', 'targetOffice'])
            ->when($filters['office_id'] ?? null, fn (Builder $q, $id) => $q->where(fn (Builder $n) => $n->where('source_office_id', $id)->orWhere('target_office_id', $id)))
            ->when($filters['user_id'] ?? null, fn (Builder $q, $id) => $q->where(fn (Builder $n) => $n->where('created_by', $id)->orWhere('derived_to', $id)))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, $search) => $q->where(fn (Builder $n) => $n->where('sender_name', 'like', '%'.$search.'%')->orWhere('recipient_name', 'like', '%'.$search.'%')->orWhereHas('document', fn (Builder $d) => $d->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%'))))
            ->latest();
        $map = fn (DocumentDerivation $d) => ['date' => $d->created_at->format('d/m/Y H:i'), 'route' => $d->document->routeSheet?->route_number ?: '—', 'cite' => $d->document->cite, 'from' => $d->sender_display_name.' · '.$d->sender_display_office, 'to' => $d->recipient_display_name.' · '.$d->recipient_display_office, 'type' => $d->type === 'official' ? 'Oficial' : 'Copia', 'action' => $d->action, 'status' => $this->derivationStatus($d->status), '_url' => route('correspondencia.documents.show', $d->document)];

        return $this->result('movements', 'Historial de movimientos', 'Trazabilidad cronológica de todas las derivaciones.', ['date' => 'Fecha', 'route' => 'Hoja de ruta', 'cite' => 'CITE', 'from' => 'Origen', 'to' => 'Destino', 'type' => 'Tipo', 'action' => 'Acción', 'status' => 'Estado'], $query, $map, $paginate, ['q', 'dates', 'office', 'user', 'derivation-status']);
    }

    private function routeSheetsReport(array $filters, bool $paginate): array
    {
        $query = DocumentRoute::query()->with(['document.type', 'document.office', 'document.creator'])->withCount('derivations')
            ->when($filters['office_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('document', fn (Builder $d) => $d->where('office_id', $id)))
            ->when($filters['document_type_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('document', fn (Builder $d) => $d->where('document_type_id', $id)))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, $search) => $q->where(fn (Builder $n) => $n->where('route_number', 'like', '%'.$search.'%')->orWhereHas('document', fn (Builder $d) => $d->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%'))))
            ->latest();
        $map = fn (DocumentRoute $r) => ['date' => $r->created_at->format('d/m/Y H:i'), 'route' => $r->route_number, 'cite' => $r->document->cite, 'type' => $r->document->type->name, 'office' => $r->document->office->name, 'creator' => $r->document->creator->name, 'reference' => $r->document->reference, 'movements' => (string) $r->derivations_count, '_url' => route('correspondencia.documents.show', $r->document)];

        return $this->result('route-sheets', 'Hojas de ruta', 'Hojas de ruta generadas y cantidad de movimientos asociados.', ['date' => 'Generación', 'route' => 'Hoja de ruta', 'cite' => 'CITE', 'type' => 'Tipo', 'office' => 'Oficina', 'creator' => 'Responsable', 'reference' => 'Referencia', 'movements' => 'Movimientos'], $query, $map, $paginate, ['q', 'dates', 'type', 'office']);
    }

    private function generalReport(array $filters, bool $paginate): array
    {
        $query = Document::query()->with(['type', 'office', 'routeSheet', 'externalCorrespondence'])->withCount(['derivations', 'files'])
            ->when($filters['document_type_id'] ?? null, fn (Builder $q, $id) => $q->where('document_type_id', $id))
            ->when($filters['office_id'] ?? null, fn (Builder $q, $id) => $q->where('office_id', $id))
            ->when($filters['user_id'] ?? null, fn (Builder $q, $id) => $q->where('created_by', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('document_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('document_date', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, $search) => $q->where(fn (Builder $n) => $n->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%')->orWhere('recipient_name', 'like', '%'.$search.'%')))
            ->latest('document_date');
        $map = fn (Document $d) => ['date' => $d->document_date->format('d/m/Y'), 'origin' => $d->externalCorrespondence ? 'Externo · '.$d->externalCorrespondence->sender_organization : 'Interno · '.$d->office->name, 'cite' => $d->externalCorrespondence?->external_cite ?: $d->cite, 'route' => $d->routeSheet?->route_number ?: '—', 'type' => $d->type->name, 'recipient' => $d->recipient_name, 'reference' => $d->reference, 'status' => $this->documentStatus($d->status), 'movements' => (string) $d->derivations_count, 'files' => (string) $d->files_count, '_url' => route('correspondencia.documents.show', $d)];

        return $this->result('general', 'Reporte general', 'Vista consolidada de documentos internos y externos, respaldos y movimientos.', ['date' => 'Fecha', 'origin' => 'Origen', 'cite' => 'CITE', 'route' => 'Hoja de ruta', 'type' => 'Tipo', 'recipient' => 'Destinatario', 'reference' => 'Referencia', 'status' => 'Estado', 'movements' => 'Mov.', 'files' => 'Archivos'], $query, $map, $paginate, ['q', 'dates', 'type', 'office', 'user', 'document-status']);
    }

    private function auditReport(array $filters, bool $paginate): array
    {
        $query = DB::connection('correspondencia')->table('audit_logs')->leftJoin('users as actors', 'actors.id', '=', 'audit_logs.actor_id')->leftJoin('users as subjects', 'subjects.id', '=', 'audit_logs.subject_user_id')
            ->when($filters['user_id'] ?? null, fn (QueryBuilder $q, $id) => $q->where('audit_logs.actor_id', $id))
            ->when($filters['from'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('audit_logs.created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('audit_logs.created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (QueryBuilder $q, $search) => $q->where(fn (QueryBuilder $n) => $n->where('audit_logs.action', 'like', '%'.$search.'%')->orWhere('actors.name', 'like', '%'.$search.'%')->orWhere('subjects.name', 'like', '%'.$search.'%')->orWhere('audit_logs.ip_address', 'like', '%'.$search.'%')))
            ->select('audit_logs.*', 'actors.name as actor_name', 'subjects.name as subject_name')->latest('audit_logs.created_at');
        $map = fn ($r) => ['date' => Carbon::parse($r->created_at)->format('d/m/Y H:i:s'), 'actor' => $r->actor_name ?: 'Sistema', 'action' => $r->action, 'subject' => $r->subject_name ?: '—', 'changes' => Str::limit((string) $r->changes, 180), 'ip' => $r->ip_address ?: '—'];

        return $this->result('audit', 'Bitácora de operaciones', 'Acciones administrativas registradas por usuario, fecha y dirección IP.', ['date' => 'Fecha', 'actor' => 'Usuario', 'action' => 'Acción', 'subject' => 'Afectado', 'changes' => 'Cambios', 'ip' => 'Dirección IP'], $query, $map, $paginate, ['q', 'dates', 'user']);
    }

    private function result(string $key, string $title, string $description, array $columns, $query, callable $map, bool $paginate, array $filterFields): array
    {
        $rows = $paginate
            ? $query->paginate(25)->withQueryString()->through($map)
            : $query->limit(10000)->get()->map($map);

        return compact('key', 'title', 'description', 'columns', 'rows', 'filterFields');
    }

    private function filters(Request $request, bool $custom = false): array
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'document_type_id' => ['nullable', 'integer', 'exists:correspondencia.document_types,id'],
            'office_id' => ['nullable', 'integer', 'exists:correspondencia.offices,id'],
            'user_id' => ['nullable', 'integer', 'exists:correspondencia.users,id'],
            'status' => ['nullable', 'string', 'in:draft,composed,routed,sent,pending,in_progress,responded,concluded,forwarded,archived'],
        ];
        if ($custom) {
            $rules['base'] = ['nullable', 'string', 'in:documents,received,sent,movements,route-sheets,general'];
        }

        return $request->validate($rules);
    }

    private function options(): array
    {
        return [
            'types' => DocumentType::query()->where('active', true)->orderBy('name')->get(),
            'offices' => Office::query()->orderBy('name')->get(),
            'users' => User::query()->where('active', true)->orderBy('name')->get(),
            'documentStatuses' => ['draft' => 'Borrador', 'composed' => 'Elaborado', 'routed' => 'Derivado'],
            'derivationStatuses' => ['sent' => 'Enviado', 'pending' => 'Pendiente', 'in_progress' => 'En atención', 'responded' => 'Respondido', 'concluded' => 'Concluido', 'forwarded' => 'Derivado nuevamente', 'archived' => 'Archivado'],
        ];
    }

    private function documentStatus(string $status): string
    {
        return ['draft' => 'Borrador', 'composed' => 'Elaborado', 'routed' => 'Derivado'][$status] ?? ucfirst($status);
    }

    private function derivationStatus(string $status): string
    {
        return ['sent' => 'Enviado', 'pending' => 'Pendiente', 'in_progress' => 'En atención', 'responded' => 'Respondido', 'concluded' => 'Concluido', 'forwarded' => 'Derivado nuevamente', 'archived' => 'Archivado'][$status] ?? ucfirst($status);
    }
}
