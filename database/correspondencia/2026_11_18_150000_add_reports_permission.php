<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissionId = DB::connection('correspondencia')->table('permissions')->where('slug', 'reports.view')->value('id');
        if (! $permissionId) {
            $permissionId = DB::connection('correspondencia')->table('permissions')->insertGetId([
                'name' => 'Consultar reportes',
                'slug' => 'reports.view',
                'group' => 'Reportes',
                'description' => 'Consultar, imprimir y exportar reportes institucionales.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $adminRoleId = DB::connection('correspondencia')->table('roles')->where('slug', 'institutional-admin')->value('id');
        if ($adminRoleId) {
            DB::connection('correspondencia')->table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $adminRoleId]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::connection('correspondencia')->table('permissions')->where('slug', 'reports.view')->value('id');
        if ($permissionId) {
            DB::connection('correspondencia')->table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::connection('correspondencia')->table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
