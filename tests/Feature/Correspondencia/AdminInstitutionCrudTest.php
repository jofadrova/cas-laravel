<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\User;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CorrespondenciaTestCase as TestCase;

class AdminInstitutionCrudTest extends TestCase
{


    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['is_admin' => true, 'active' => true]);
    }

    public function test_admin_can_create_institution_with_logo(): void
    {
        $response = $this->actingAs($this->admin)->post(route('correspondencia.admin.institutions.store'), [
            'name' => 'Agencia Boliviana de Documentación',
            'full_acronym' => 'abd institucional',
            'route_code' => 'ab1',
            'address' => 'Av. Principal 123, La Paz',
            'phones' => '+591 2 2123456',
            'active' => '1',
            'logo' => UploadedFile::fake()->image('logo.png', 500, 500),
        ]);

        $institution = Institution::where('name', 'Agencia Boliviana de Documentación')->firstOrFail();
        $response->assertRedirect(route('correspondencia.admin.institutions.show', $institution));
        $this->assertSame('ABD INSTITUCIONAL', $institution->full_acronym);
        $this->assertSame('AB1', $institution->route_code);
        Storage::disk('public')->assertExists($institution->logo_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'institution_created']);
    }

    public function test_admin_can_list_update_remove_logo_and_soft_delete_institution(): void
    {
        $oldLogo = UploadedFile::fake()->image('old.png')->store('institutions/logos', 'public');
        $institution = Institution::factory()->create(['logo_path' => $oldLogo]);

        $this->actingAs($this->admin)->get(route('correspondencia.admin.institutions.index'))->assertOk()->assertSee($institution->name);
        $this->actingAs($this->admin)->put(route('correspondencia.admin.institutions.update', $institution), [
            'name' => 'Institución Actualizada',
            'full_acronym' => 'IA',
            'route_code' => 'IAC',
            'address' => 'Nueva dirección',
            'phones' => '2222222',
            'active' => '1',
            'remove_logo' => '1',
        ])->assertRedirect(route('correspondencia.admin.institutions.show', $institution));

        $this->assertNull($institution->fresh()->logo_path);
        Storage::disk('public')->assertMissing($oldLogo);

        $this->actingAs($this->admin)->delete(route('correspondencia.admin.institutions.destroy', $institution))->assertRedirect(route('correspondencia.admin.institutions.index'));
        $this->assertSoftDeleted($institution);
    }

    public function test_regular_user_cannot_manage_institutions(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('correspondencia.admin.institutions.index'))->assertForbidden();
    }
}
