<?php

namespace Tests\Feature\Correspondencia;

use App\Models\User;
use App\Correspondencia\Models\User as Perfil;
use App\Correspondencia\Models\Office;
use Spatie\Permission\Models\Permission;
use Tests\CorrespondenciaTestCase;

class UnifiedUsersTest extends CorrespondenciaTestCase
{
    public function test_documentary_features_are_managed_from_the_existing_account(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@test.local', 'password' => 'password', 'estado' => 'ACTIVO']);
        Permission::findOrCreate('usuarios.ver', 'web');
        $admin->givePermissionTo(['usuarios.ver', 'correspondencia.administrar']);
        $office = Office::factory()->create();
        $before = $admin->fresh()->getAttributes();
        $this->actingAs($admin)->get(route('usuarios.index'))->assertOk()->assertDontSee('Usuarios de correspondencia');
        $this->get(route('usuarios.correspondencia.edit', $admin))->assertOk()->assertSee('Tipos documentales permitidos');
        $payload = ['active' => 1, 'office_id' => $office->id, 'rubric' => 'ADM', 'job_title' => 'Administrador'];
        $this->put(route('usuarios.correspondencia.update', $admin), $payload)->assertSessionHasNoErrors()->assertRedirect(route('usuarios.index'));
        $this->put(route('usuarios.correspondencia.update', $admin), $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, Perfil::where('scas_user_id', $admin->id)->count());
        $this->assertSame($before, $admin->fresh()->getAttributes());
        $this->put(route('usuarios.correspondencia.update', $admin), ['active' => 1])->assertSessionHasErrors(['office_id', 'rubric']);
        $admin->revokePermissionTo('correspondencia.administrar');
        $this->get(route('usuarios.correspondencia.edit', $admin))->assertForbidden();
    }
}
