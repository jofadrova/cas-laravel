<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\CorrespondenciaTestCase;

class UnifiedRolesTest extends CorrespondenciaTestCase
{
    public function test_existing_scas_role_controls_documentary_access_and_revocation(): void
    {
        $profile = User::factory()->create();
        $role = Role::create(['name' => 'Secretaria', 'guard_name' => 'web']);
        $role->givePermissionTo(['correspondencia.admin.access', 'correspondencia.reports.view']);
        $profile->scasAccount->assignRole($role);
        $this->actingAs($profile)->get(route('correspondencia.reports.index'))->assertOk();
        $this->get(route('correspondencia.admin.document-types.index'))->assertForbidden();
        $role->revokePermissionTo('correspondencia.reports.view');
        $this->get(route('correspondencia.reports.index'))->assertForbidden();
        $this->assertSame(1, Role::count());
    }

    public function test_legacy_admin_flag_cannot_bypass_scas_permissions(): void
    {
        $profile = User::factory()->create(['is_admin' => true]);
        $profile->scasAccount->revokePermissionTo('correspondencia.administrar');
        $this->assertFalse($profile->fresh()->is_admin);
        $this->actingAs($profile)->get(route('correspondencia.admin.settings'))->assertForbidden();
    }

    public function test_duplicate_routes_and_editable_role_fields_are_removed(): void
    {
        $profile = User::factory()->create(['is_admin' => true]);
        foreach (['roles', 'permissions'] as $resource) {
            $this->assertFalse(Route::has('correspondencia.admin.'.$resource.'.index'));
        }
        $this->actingAs($profile)->get(route('correspondencia.dashboard'))->assertOk()->assertDontSee('Roles y permisos');
        $this->get('/correspondencia/admin/roles')->assertNotFound();
        $this->assertFalse(Route::has('correspondencia.admin.users.update'));
    }

    public function test_migration_adds_permissions_to_existing_admin_role_without_changing_financial_grants(): void
    {
        $role = Role::create(['name' => 'Administrador', 'guard_name' => 'web']);
        $financial = Permission::create(['name' => 'contabilidad.comprobantes.ver', 'guard_name' => 'web']);
        $role->givePermissionTo($financial);
        (require database_path('migrations/2026_11_30_010000_unify_correspondencia_permissions.php'))->up();
        $this->assertTrue($role->fresh()->hasPermissionTo($financial));
        $this->assertTrue($role->fresh()->hasPermissionTo('correspondencia.administrar'));
        $this->assertSame(['Administrador'], Role::pluck('name')->all());
    }
}
