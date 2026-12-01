<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\User as DocumentaryUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\CorrespondenciaTestCase;

class ScasIntegrationTest extends CorrespondenciaTestCase
{
    public function test_scas_admin_enters_with_existing_session_and_keeps_financial_identity(): void
    {
        $account = $this->account();
        $role = Role::create(['name' => 'Administrador', 'guard_name' => 'web']);
        $permission = Permission::create(['name' => 'contabilidad.comprobantes.ver', 'guard_name' => 'web']);
        $role->givePermissionTo($permission, 'correspondencia.administrar');
        $account->assignRole($role);
        $before = $account->fresh()->getAttributes();
        $this->actingAs($account)->get(route('correspondencia.dashboard'))->assertOk()->assertSee('Correspondencia');
        $this->assertSame($before, $account->fresh()->getAttributes());
        $this->assertTrue(auth('web')->user()->is($account));
        $this->assertTrue($account->can('contabilidad.comprobantes.ver'));
        $this->assertTrue(DocumentaryUser::where('scas_user_id', $account->id)->firstOrFail()->is_admin);
        $this->assertSame(\App\Http\Controllers\PrestamoController::class.'@index', Route::getRoutes()->getByName('prestamos.index')->getActionName());
    }

    public function test_documentary_admin_does_not_receive_financial_permissions_and_cannot_reset_passwords(): void
    {
        $user = DocumentaryUser::factory()->create(['is_admin' => true]);
        Permission::create(['name' => 'contabilidad.comprobantes.ver', 'guard_name' => 'web']);
        $this->actingAs($user)->get(route('correspondencia.admin.settings'))->assertOk();
        $this->assertFalse(Gate::allows('contabilidad.comprobantes.ver'));
        $this->assertFalse(Route::has('correspondencia.admin.users.password.update'));
        $this->assertFalse(Route::has('correspondencia.profile.password'));
        $this->get(route('contabilidad.comprobantes.index'))->assertForbidden();
    }

    public function test_access_requires_a_linked_active_documentary_profile(): void
    {
        $account = $this->account();
        $this->actingAs($account)->get(route('correspondencia.dashboard'))->assertForbidden();
        $profile = DocumentaryUser::factory()->create(['scas_user_id' => $account->id, 'active' => false]);
        $this->get(route('correspondencia.dashboard'))->assertForbidden();
        $profile->update(['active' => true]);
        $this->get(route('correspondencia.dashboard'))->assertOk();
        $account->update(['estado' => 'INACTIVO']);
        $this->get(route('correspondencia.dashboard'))->assertForbidden();
    }

    public function test_independent_documentary_user_creation_is_removed(): void
    {
        $this->assertFalse(Route::has('correspondencia.admin.users.store'));
        $this->assertTrue(Route::has('usuarios.correspondencia.update'));
    }

    public function test_module_can_be_rolled_back_without_dropping_scas_users_or_permissions(): void
    {
        $account = $this->account();
        (require database_path('migrations/2026_11_30_000000_integrate_correspondencia.php'))->down();
        $this->assertTrue(User::whereKey($account->id)->exists());
        $this->assertTrue(DB::connection()->getSchemaBuilder()->hasTable('permissions'));
        $this->assertFalse(DB::connection('correspondencia')->getSchemaBuilder()->hasTable('documents'));
    }

    private function account(): User
    {
        return User::create(['username' => 'scas-test', 'name' => 'Usuario SCAS', 'email' => 'scas@scas.test', 'password' => 'password', 'estado' => 'ACTIVO']);
    }
}
