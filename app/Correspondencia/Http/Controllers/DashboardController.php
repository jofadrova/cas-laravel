<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\User;
use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->loadMissing('office.institution');
        $institution = $user->office?->institution;
        $isAdministrator = $user->can('correspondencia.access-admin');
        $adminOverviewUrl = route('dashboard');
        $usersUrl = $user->can('correspondencia.manage-users') ? route('correspondencia.admin.users.index') : $adminOverviewUrl;
        $metrics = $isAdministrator
            ? [
                ['label' => 'Usuarios registrados', 'value' => User::count(), 'tone' => 'blue', 'href' => $usersUrl],
                ['label' => 'Usuarios activos', 'value' => User::where('active', true)->count(), 'tone' => 'green', 'href' => $user->can('correspondencia.manage-users') ? route('correspondencia.admin.users.index', ['status' => 'active']) : $adminOverviewUrl],
                ['label' => 'Documentos registrados', 'value' => \App\Correspondencia\Models\Document::count(), 'tone' => 'violet', 'href' => $adminOverviewUrl],
                ['label' => 'Movimientos (24 h)', 'value' => DocumentDerivation::where('created_at', '>=', now()->subDay())->count(), 'tone' => 'amber', 'href' => $adminOverviewUrl],
            ]
            : [
                ['label' => 'Entrada', 'value' => DB::connection('correspondencia')->table('document_derivations')->where('derived_to', $user->id)->where('status', 'sent')->count(), 'tone' => 'blue', 'href' => route('correspondencia.inbox')],
                ['label' => 'Pendientes', 'value' => DB::connection('correspondencia')->table('document_derivations')->where('derived_to', $user->id)->whereIn('status', ['pending', 'in_progress', 'responded', 'concluded'])->count(), 'tone' => 'amber', 'href' => route('correspondencia.pending')],
                ['label' => 'Enviados', 'value' => DB::connection('correspondencia')->table('document_derivations')->where('created_by', $user->id)->whereIn('status', ['sent', 'pending', 'in_progress', 'responded', 'concluded', 'forwarded', 'archived'])->count(), 'tone' => 'green', 'href' => route('correspondencia.sent')],
                ['label' => 'Archivados', 'value' => DB::connection('correspondencia')->table('document_archives')->where('user_id', $user->id)->whereNull('unarchived_at')->count(), 'tone' => 'violet', 'href' => route('correspondencia.archive')],
            ];

        $recentEvents = $isAdministrator
            ? DB::connection('correspondencia')->table('audit_logs')
                ->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
                ->select('audit_logs.action as event', 'audit_logs.created_at', 'users.name')
                ->latest('audit_logs.created_at')
                ->limit(6)
                ->get()
            : collect();

        $warningDays = max(1, SystemSetting::integer('deadline_warning_days', 3));
        $deadlineBase = DocumentDerivation::query()->whereIn('status', ['sent', 'pending', 'in_progress']);
        if (! $isAdministrator) $deadlineBase->where('derived_to', $user->id);
        $deadlineSummary = [
            'urgent' => (clone $deadlineBase)->where('urgent', true)->count(),
            'overdue' => (clone $deadlineBase)->whereDate('response_due_at', '<', today())->count(),
            'due_soon' => (clone $deadlineBase)->whereBetween('response_due_at', [today(), today()->addDays($warningDays)])->count(),
        ];

        return view('correspondencia.dashboard', compact('metrics', 'recentEvents', 'isAdministrator', 'deadlineSummary', 'warningDays', 'institution'));
    }
}
