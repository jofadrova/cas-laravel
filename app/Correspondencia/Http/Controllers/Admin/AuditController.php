<?php

namespace App\Correspondencia\Http\Controllers\Admin;

use App\Correspondencia\Http\Controllers\Controller;
use App\Correspondencia\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $logs = $this->query($filters)->paginate(30)->withQueryString();
        $users = User::query()->orderBy('name')->get(['id', 'name']);
        $actions = DB::connection('correspondencia')->table('audit_logs')->distinct()->orderBy('action')->pluck('action');
        return view('correspondencia.admin.audit.index', compact('logs', 'filters', 'users', 'actions'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Fecha', 'Usuario', 'Acción', 'Documento', 'IP', 'Valores anteriores/nuevos'], ';');
            $this->query($filters)->orderBy('audit_logs.id')->chunk(500, function ($rows) use ($output): void {
                foreach ($rows as $row) fputcsv($output, [$row->created_at, $row->actor_name ?: 'Sistema', $row->action, $row->cite ?: '—', $row->ip_address ?: '—', $row->changes ?: '—'], ';');
            });
            fclose($output);
        }, 'auditoria-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        return $request->validate(['q' => ['nullable', 'string', 'max:150'], 'user_id' => ['nullable', 'integer', 'exists:correspondencia.users,id'], 'action' => ['nullable', 'string', 'max:64'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
    }

    private function query(array $filters): Builder
    {
        return DB::connection('correspondencia')->table('audit_logs')->leftJoin('users as actors', 'actors.id', '=', 'audit_logs.actor_id')->leftJoin('documents', 'documents.id', '=', 'audit_logs.document_id')
            ->select('audit_logs.*', 'actors.name as actor_name', 'documents.cite', 'documents.reference')
            ->when($filters['user_id'] ?? null, fn (Builder $q, $id) => $q->where('audit_logs.actor_id', $id))
            ->when($filters['action'] ?? null, fn (Builder $q, $action) => $q->where('audit_logs.action', $action))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('audit_logs.created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('audit_logs.created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, $search) => $q->where(fn (Builder $n) => $n->where('actors.name', 'like', '%'.$search.'%')->orWhere('audit_logs.action', 'like', '%'.$search.'%')->orWhere('audit_logs.ip_address', 'like', '%'.$search.'%')->orWhere('documents.cite', 'like', '%'.$search.'%')->orWhere('documents.reference', 'like', '%'.$search.'%')))
            ->latest('audit_logs.created_at');
    }
}
