<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Tests\CorrespondenciaTestCase as TestCase;

class AdminOfficeHierarchyTest extends TestCase
{


    private User $admin;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true, 'active' => true]);
        $this->institution = Institution::factory()->create();
    }

    public function test_admin_can_create_a_root_and_ordered_dependencies(): void
    {
        $this->actingAs($this->admin)->post(route('correspondencia.admin.offices.store', $this->institution), $this->payload([
            'name' => 'Presidencia',
            'document_code' => 'PRE',
            'parent_id' => '',
        ]))->assertSessionHasNoErrors();

        $root = Office::where('institution_id', $this->institution->id)->where('name', 'Presidencia')->firstOrFail();
        $this->assertNull($root->parent_id);
        $this->assertSame(1, $root->root_guard);

        $this->actingAs($this->admin)->post(route('correspondencia.admin.offices.store', $this->institution), $this->payload([
            'name' => 'Gerencia Administrativa Financiera',
            'document_code' => 'GAF',
            'parent_id' => $root->id,
            'sort_order' => 10,
        ]))->assertSessionHasNoErrors();

        $child = Office::where('institution_id', $this->institution->id)->where('document_code', 'GAF')->firstOrFail();
        $this->assertTrue($child->parent->is($root));
        $this->assertNull($child->root_guard);
        $this->actingAs($this->admin)->get(route('correspondencia.admin.offices.chart', $this->institution))->assertOk()->assertSee('Presidencia')->assertSee('Gerencia Administrativa Financiera');
    }

    public function test_institution_cannot_have_two_roots_or_cross_institution_parents(): void
    {
        $root = $this->root();

        $this->actingAs($this->admin)->post(route('correspondencia.admin.offices.store', $this->institution), $this->payload([
            'name' => 'Segunda cabeza',
            'document_code' => 'SEG',
            'parent_id' => '',
        ]))->assertSessionHasErrors('parent_id');

        $otherRoot = Office::factory()->create(['institution_id' => Institution::factory(), 'document_code' => 'OTR']);
        $this->actingAs($this->admin)->post(route('correspondencia.admin.offices.store', $this->institution), $this->payload([
            'name' => 'Dependencia inválida',
            'document_code' => 'INV',
            'parent_id' => $otherRoot->id,
        ]))->assertSessionHasErrors('parent_id');

        $this->assertSame(1, Office::where('institution_id', $this->institution->id)->count());
        $this->assertNotNull($root);
    }

    public function test_cycles_and_deleting_parent_with_children_are_blocked(): void
    {
        $root = $this->root();
        $child = Office::factory()->create([
            'institution_id' => $this->institution->id,
            'parent_id' => $root->id,
            'root_guard' => null,
            'document_code' => 'GAF',
        ]);
        $grandchild = Office::factory()->create([
            'institution_id' => $this->institution->id,
            'parent_id' => $child->id,
            'root_guard' => null,
            'document_code' => 'TES',
        ]);

        $this->actingAs($this->admin)->put(route('correspondencia.admin.offices.update', [$this->institution, $child]), $this->payload([
            'name' => $child->name,
            'document_code' => $child->document_code,
            'parent_id' => $grandchild->id,
        ]))->assertSessionHasErrors('parent_id');

        $this->actingAs($this->admin)->delete(route('correspondencia.admin.offices.destroy', [$this->institution, $root]))->assertSessionHas('error');
        $this->assertNotSoftDeleted($root);
        $this->actingAs($this->admin)->delete(route('correspondencia.admin.institutions.destroy', $this->institution))->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->institution);
    }

    public function test_regular_user_cannot_manage_offices(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get(route('correspondencia.admin.offices.index', $this->institution))->assertForbidden();
    }

    private function root(): Office
    {
        return Office::factory()->create([
            'institution_id' => $this->institution->id,
            'name' => 'Presidencia',
            'document_code' => 'PRE',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Unidad Administrativa',
            'acronym' => 'UA',
            'document_code' => 'UA',
            'document_header' => '',
            'parent_id' => '',
            'sort_order' => 0,
            'active' => '1',
        ], $overrides);
    }
}
