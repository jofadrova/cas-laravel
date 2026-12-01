<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\DocumentFolder;
use App\Correspondencia\Models\DocumentRelationship;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Tests\CorrespondenciaTestCase as TestCase;

class DocumentArchiveTest extends TestCase
{


    public function test_recipient_can_attend_respond_conclude_archive_and_restore_a_derivation(): void
    {
        [$sender, $recipient, $type, $office] = $this->context();
        $document = $this->document($sender, $type, $office, 'CICE-INF-0001/2026');
        $derivation = $this->derivation($document, $sender, $recipient, $office);

        $this->actingAs($recipient)->post(route('correspondencia.documents.derivations.attend', [$document, $derivation]))->assertRedirect();
        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'in_progress']);
        $this->actingAs($recipient)->patch(route('correspondencia.documents.derivations.respond', [$document, $derivation]), ['final_response' => 'Trámite atendido favorablemente.'])->assertRedirect();
        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'responded', 'final_response' => 'Trámite atendido favorablemente.']);
        $this->actingAs($recipient)->post(route('correspondencia.documents.derivations.conclude', [$document, $derivation]))->assertRedirect();
        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'concluded']);

        $this->actingAs($recipient)->post(route('correspondencia.archive.folders.store'), ['name' => 'Atendidos'])->assertRedirect();
        $folder = DocumentFolder::firstOrFail();

        $this->actingAs($recipient)->post(route('correspondencia.archive.store', $document), [
            'folder_id' => $folder->id,
            'derivation_id' => $derivation->id,
        ])->assertRedirect(route('correspondencia.archive'));

        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'archived']);
        $archive = $recipient->documentArchives()->firstOrFail();
        $this->assertSame($folder->id, $archive->document_folder_id);
        $this->actingAs($recipient)->get(route('correspondencia.archive'))->assertOk()->assertSee($document->cite);

        $this->actingAs($recipient)->patch(route('correspondencia.archive.restore', $archive))->assertRedirect(route('correspondencia.archive'));
        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'concluded']);
        $this->assertNotNull($archive->fresh()->unarchived_at);
    }

    public function test_composed_response_document_is_linked_and_marks_the_derivation_as_responded(): void
    {
        [$sender, $recipient, $type, $office] = $this->context();
        $recipient->permittedDocumentTypes()->attach($type->id, ['assigned_by' => $sender->id]);
        $original = $this->document($sender, $type, $office, 'CICE-INF-0004/2026');
        $derivation = $this->derivation($original, $sender, $recipient, $office);
        $this->actingAs($recipient)->post(route('correspondencia.documents.derivations.attend', [$original, $derivation]))->assertRedirect();

        $this->actingAs($recipient)->post(route('correspondencia.documents.store'), [
            'response_derivation_id' => $derivation->id,
            'document_type_id' => $type->id,
            'document_date' => '2026-11-18',
            'recipient_user_id' => $sender->id,
            'reference' => 'Respuesta al trámite original',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $response = Document::query()->where('created_by', $recipient->id)->firstOrFail();
        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'response_document_id' => $response->id, 'status' => 'in_progress']);
        $this->actingAs($recipient)->put(route('correspondencia.documents.compose.update', $response), [
            'content_html' => '<p>Respuesta formal del trámite.</p>',
            'create_route' => '0',
        ])->assertRedirect(route('correspondencia.documents.show', $response));

        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'responded', 'response_document_id' => $response->id]);
    }

    public function test_archived_documents_can_be_grouped_without_cycles_or_cross_user_changes(): void
    {
        [$owner, $otherUser, $type, $office] = $this->context();
        $parent = $this->document($owner, $type, $office, 'CICE-INF-0002/2026');
        $child = $this->document($owner, $type, $office, 'CICE-INF-0003/2026');

        $this->actingAs($owner)->post(route('correspondencia.archive.store', $parent))->assertRedirect(route('correspondencia.archive'));
        $this->actingAs($owner)->post(route('correspondencia.archive.store', $child))->assertRedirect(route('correspondencia.archive'));
        $this->actingAs($owner)->post(route('correspondencia.archive.relationships.store'), [
            'parent_document_id' => $parent->id,
            'child_document_id' => $child->id,
        ])->assertRedirect();

        $relationship = DocumentRelationship::firstOrFail();
        $this->assertSame($parent->id, $relationship->parent_document_id);
        $this->actingAs($owner)->post(route('correspondencia.archive.relationships.store'), [
            'parent_document_id' => $child->id,
            'child_document_id' => $parent->id,
        ])->assertSessionHasErrors('relationship');
        $this->actingAs($otherUser)->delete(route('correspondencia.archive.relationships.destroy', $relationship))->assertForbidden();
    }

    private function context(): array
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Sistemas', 'document_code' => 'SIS', 'active' => true, 'root_guard' => 1]);
        $sender = User::factory()->create(['office_id' => $office->id, 'is_admin' => false]);
        $recipient = User::factory()->create(['office_id' => $office->id, 'is_admin' => false]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => '{tipo}-{correlativo}/{anio}', 'active' => true]);

        return [$sender, $recipient, $type, $office];
    }

    private function document(User $owner, DocumentType $type, Office $office, string $cite): Document
    {
        return Document::create([
            'document_type_id' => $type->id,
            'office_id' => $office->id,
            'created_by' => $owner->id,
            'cite' => $cite,
            'document_date' => '2026-11-18',
            'recipient_name' => 'Destinatario de prueba',
            'reference' => 'Documento para archivo',
            'status' => 'routed',
        ]);
    }

    private function derivation(Document $document, User $sender, User $recipient, Office $office): DocumentDerivation
    {
        return $document->derivations()->create([
            'created_by' => $sender->id,
            'derived_to' => $recipient->id,
            'target_office_id' => $office->id,
            'type' => 'official',
            'action' => 'Responder',
            'instructions' => 'Atender el documento',
            'status' => 'pending',
            'received_at' => now(),
            'received_by' => $recipient->id,
        ]);
    }
}
