<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\DocumentType;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Correspondencia\Models\User;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CorrespondenciaTestCase as TestCase;

class AdminDocumentTypeCrudTest extends TestCase
{


    public function test_system_admin_can_manage_document_types_with_templates(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true, 'active' => true]);
        $response = $this->actingAs($admin)->post(route('correspondencia.admin.document-types.store'), [
            'name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'inf', 'slug' => 'informe',
            'cite_pattern' => '{institucion}-{oficina}-{tipo}-{correlativo}/{anio}',
            'has_own_cite' => '0', 'uses_routes' => '0', 'active' => '1',
            'description' => 'Comunicación técnica.', 'template' => UploadedFile::fake()->create('informe.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);
        $type = DocumentType::where('slug', 'informe')->firstOrFail();
        $response->assertRedirect(route('correspondencia.admin.document-types.show', $type));
        $this->assertSame('INF', $type->abbreviation);
        Storage::disk('local')->assertExists($type->template_path);
        $this->actingAs($admin)->put(route('correspondencia.admin.document-types.update', $type), [
            'name' => 'Informe técnico', 'plural_name' => 'Informes técnicos', 'abbreviation' => 'INF', 'slug' => 'informe',
            'cite_pattern' => '{institucion}/{tipo}/{correlativo}/{anio}', 'has_own_cite' => '0', 'uses_routes' => '0', 'active' => '1',
        ])->assertRedirect(route('correspondencia.admin.document-types.show', $type));
        $this->assertDatabaseHas('document_types', ['id' => $type->id, 'name' => 'Informe técnico']);
        $this->actingAs($admin)->delete(route('correspondencia.admin.document-types.destroy', $type))->assertRedirect(route('correspondencia.admin.document-types.index'));
        $this->assertSoftDeleted($type);
    }

    public function test_cite_pattern_rejects_php_and_unknown_variables(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'active' => true]);
        $base = ['name' => 'Carta', 'plural_name' => 'Cartas', 'abbreviation' => 'CAR', 'slug' => 'carta', 'has_own_cite' => '0', 'uses_routes' => '0', 'active' => '1'];
        $this->actingAs($admin)->post(route('correspondencia.admin.document-types.store'), $base + ['cite_pattern' => '<?php echo 1; ?>'])->assertSessionHasErrors('cite_pattern');
        $this->actingAs($admin)->post(route('correspondencia.admin.document-types.store'), $base + ['cite_pattern' => '{usuario}-{anio}'])->assertSessionHasErrors('cite_pattern');
    }

    public function test_permission_grants_only_document_type_administration(): void
    {
        $role = Role::create(['name' => 'Configurador documental', 'guard_name' => 'web']);
        $role->givePermissionTo(['correspondencia.admin.access', 'correspondencia.document-types.manage']);
        $user = User::factory()->create(['is_admin' => false, 'active' => true]);
        $user->scasAccount->assignRole($role);
        $this->actingAs($user)->get(route('correspondencia.admin.document-types.index'))->assertOk();
        $this->actingAs($user)->get(route('roles.index'))->assertForbidden();
    }
}
