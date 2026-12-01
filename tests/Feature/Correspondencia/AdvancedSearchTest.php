<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Tests\CorrespondenciaTestCase as TestCase;

class AdvancedSearchTest extends TestCase
{


    public function test_search_only_returns_documents_within_the_users_access_scope(): void
    {
        [$owner, $recipient, $outsider, $type, $office] = $this->context();
        $accessible = $this->document($owner, $type, $office, 'SIS-INF-0001/2026', 'Auditoría presupuestaria anual');
        $hidden = $this->document($outsider, $type, $office, 'SIS-INF-0002/2026', 'Auditoría presupuestaria reservada');
        $accessible->derivations()->create([
            'created_by' => $owner->id,
            'derived_to' => $recipient->id,
            'target_office_id' => $office->id,
            'type' => 'official',
            'action' => 'Revisar',
            'instructions' => 'Revisar el informe',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($recipient)->get(route('correspondencia.search', ['q' => 'Auditoría presupuestaria']));

        $response->assertOk()->assertSee($accessible->cite)->assertDontSee($hidden->cite);
    }

    public function test_search_filters_route_content_and_personal_archive_status(): void
    {
        [$owner, , , $type, $office] = $this->context();
        $document = $this->document($owner, $type, $office, 'SIS-INF-0003/2026', 'Seguimiento operativo');
        $document->update(['content_html' => '<p>Resultado técnico verificable del proyecto.</p>']);
        $document->routeSheet()->create([
            'created_by' => $owner->id,
            'sequence_number' => 7,
            'route_number' => 'CIC/2026-00007',
            'status' => 'created',
        ]);
        $document->archives()->create([
            'user_id' => $owner->id,
            'archived_at' => now(),
        ]);

        $this->actingAs($owner)->get(route('correspondencia.search', [
            'route' => '00007',
            'content' => 'técnico verificable',
            'archive_scope' => 'archived',
        ]))->assertOk()->assertSee($document->cite)->assertSee('Archivado');

        $this->actingAs($owner)->get(route('correspondencia.search', [
            'q' => 'Resultado técnico',
            'archive_scope' => 'active',
        ]))->assertOk()->assertDontSee($document->cite);
    }

    private function context(): array
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Sistemas', 'document_code' => 'SIS', 'active' => true, 'root_guard' => 1]);
        $owner = User::factory()->create(['office_id' => $office->id]);
        $recipient = User::factory()->create(['office_id' => $office->id]);
        $outsider = User::factory()->create(['office_id' => $office->id]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => '{tipo}-{correlativo}/{anio}', 'active' => true]);

        return [$owner, $recipient, $outsider, $type, $office];
    }

    private function document(User $owner, DocumentType $type, Office $office, string $cite, string $reference): Document
    {
        return Document::create([
            'document_type_id' => $type->id,
            'office_id' => $office->id,
            'created_by' => $owner->id,
            'cite' => $cite,
            'document_date' => '2026-11-18',
            'recipient_name' => 'Destinatario de prueba',
            'reference' => $reference,
            'status' => 'routed',
        ]);
    }
}
