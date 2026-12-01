<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\User;
use Tests\CorrespondenciaTestCase;

class GlobalProfileTest extends CorrespondenciaTestCase
{
    public function test_profile_is_global_and_preserves_documentary_preferences(): void
    {
        $profile = User::factory()->create();
        $this->actingAs($profile)->get(route('profile.edit'))->assertOk()->assertSee('Mi perfil')->assertSee('Destinatarios frecuentes');
        $this->get(route('correspondencia.profile.edit'))->assertRedirect(route('profile.edit'));
        $name = $profile->name;
        $this->from(route('profile.edit'))->put(route('correspondencia.profile.update'), ['compact_trays' => 1, 'email_alerts' => 1, 'name' => 'Otra identidad'])
            ->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $this->assertTrue($profile->fresh()->preferences['email_alerts']);
        $this->assertSame($name, $profile->fresh()->name);
    }
}
