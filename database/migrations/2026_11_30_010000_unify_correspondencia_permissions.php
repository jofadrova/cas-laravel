<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = collect([
            'administrar', 'admin.access', 'users.manage', 'institutions.manage',
            'offices.manage', 'document-types.manage', 'external-correspondence.manage',
            'reports.view', 'documents.view', 'documents.manage',
        ])->map(fn ($name) => 'correspondencia.'.$name);

        DB::transaction(function () use ($names): void {
            foreach ($names as $name) Permission::findOrCreate($name, 'web');
            // Reuse the existing SCAS administrator role, without replacing its permissions.
            Role::where('name', 'Administrador')->where('guard_name', 'web')->first()?->givePermissionTo($names->all());

            // Preserve prior grants on the linked SCAS account, without creating duplicate roles
            // or widening the permissions of other members of an existing financial role.
            $legacy = DB::connection('correspondencia');
            foreach ($legacy->table('users')->whereNull('deleted_at')->whereNotNull('scas_user_id')->get() as $profile) {
                $account = \App\Models\User::find($profile->scas_user_id);
                if (! $account) continue;
                $grants = $legacy->table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
                    ->join('permission_role', 'permission_role.role_id', '=', 'roles.id')
                    ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                    ->where('role_user.user_id', $profile->id)->where('roles.active', true)
                    ->whereNull('roles.deleted_at')->whereNull('permissions.deleted_at')
                    ->where('permissions.slug', '!=', 'roles.manage')->pluck('permissions.slug')
                    ->map(fn ($slug) => 'correspondencia.'.$slug);
                if ($profile->is_admin) $grants->push('correspondencia.administrar');
                foreach ($grants->unique() as $grant) {
                    $permission = Permission::findOrCreate($grant, 'web');
                    if (! $account->hasPermissionTo($permission)) $account->givePermissionTo($permission);
                }
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Central permissions may have been assigned to existing SCAS roles since migration.
        // Keep those user-managed assignments rather than silently revoking access.
    }
};
