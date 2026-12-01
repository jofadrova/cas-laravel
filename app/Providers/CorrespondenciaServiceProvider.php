<?php

namespace App\Providers;

use App\Correspondencia\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class CorrespondenciaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $connection = config('database.connections.'.config('database.default'));
        $connection['prefix'] = 'cice_';
        $connection['prefix_indexes'] = true;
        config(['database.connections.correspondencia' => $connection]);
        config(['auth.guards.correspondencia' => ['driver' => 'correspondencia']]);
    }

    public function boot(): void
    {
        View::composer('dashboard', function ($view): void {
            $account = Auth::guard('web')->user();
            if (! $account || ! $account->getAllPermissions()->pluck('name')->intersect(['correspondencia.administrar', 'correspondencia.admin.access'])->count()) return;
            if (! Gate::allows('correspondencia.access-admin')) return;
            $view->with('correspondenciaAdmin', [
                'metrics' => [
                    'Usuarios' => User::count(),
                    'Instituciones' => \App\Correspondencia\Models\Institution::count(),
                    'Oficinas' => \App\Correspondencia\Models\Office::count(),
                    'Documentos' => \App\Correspondencia\Models\Document::count(),
                ],
                'activity' => \Illuminate\Support\Facades\DB::connection('correspondencia')->table('audit_logs')
                    ->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
                    ->select('audit_logs.*', 'users.name as actor_name')->latest('audit_logs.created_at')->limit(8)->get(),
            ]);
        });
        Auth::viaRequest('correspondencia', function () {
            $account = Auth::guard('web')->user();
            return $account ? User::where('scas_user_id', $account->id)->where('active', true)->first() : null;
        });

        View::composer('correspondencia.layouts.app', function ($view): void {
            $user = Auth::guard('correspondencia')->user();
            if (! $user) return;
            $query = \App\Correspondencia\Models\DocumentDerivation::where('derived_to', $user->id);
            $view->with('navCounts', [
                'inbox' => (clone $query)->where('status', 'sent')->count(),
                'pending' => (clone $query)->whereIn('status', ['pending', 'in_progress'])->count(),
            ]);
        });

        foreach ([
            'access-admin' => 'admin.access',
            'manage-users' => 'users.manage',
            'manage-institutions' => 'institutions.manage',
            'manage-offices' => 'offices.manage',
            'manage-document-types' => 'document-types.manage',
            'manage-external-correspondence' => 'external-correspondence.manage',
            'view-reports' => 'reports.view',
        ] as $ability => $permission) {
            Gate::define('correspondencia.'.$ability, fn ($account): bool =>
                (bool) Auth::guard('correspondencia')->user()?->hasPermission($permission));
        }
    }
}
