<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\ExternalCorrespondence;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CorrespondenciaTestCase as TestCase;

class ExternalCorrespondenceTest extends TestCase
{


    public function test_ventanilla_registers_dispatches_and_recovers_cancelled_external_correspondence(): void
    {
        Storage::fake('local');
        [$registrar, $recipient, $type] = $this->context();

        $this->actingAs($registrar)->post(route('correspondencia.external.store'), [
            'document_type_id' => $type->id,
            'recipient_user_id' => $recipient->id,
            'external_cite' => 'EXT-ORIG-125/2026',
            'external_document_date' => '2026-11-17',
            'sender_name' => 'María Externa',
            'sender_job_title' => 'Representante legal',
            'sender_organization' => 'Entidad Externa S.A.',
            'origin' => 'La Paz',
            'received_at' => '2026-11-18 09:30',
            'reference' => 'Solicitud externa de prueba',
            'page_count' => 4,
            'digital_files' => [UploadedFile::fake()->create('solicitud.pdf', 100, 'application/pdf')],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $external = ExternalCorrespondence::with('document.routeSheet')->firstOrFail();
        $this->assertSame('pending', $external->status);
        $this->assertNotNull($external->document->routeSheet);
        $this->assertDatabaseHas('document_files', ['document_id' => $external->document_id, 'original_name' => 'solicitud.pdf']);

        $this->actingAs($registrar)->post(route('correspondencia.external.dispatch', $external), [
            'action' => 'Atender',
            'instructions' => 'Revisar y emitir respuesta.',
        ])->assertRedirect(route('correspondencia.external.sent'));

        $derivation = DocumentDerivation::firstOrFail();
        $this->assertDatabaseHas('external_correspondences', ['id' => $external->id, 'status' => 'sent']);
        $this->assertSame($recipient->id, $derivation->derived_to);
        $this->actingAs($recipient)->get(route('correspondencia.inbox'))->assertOk()->assertSee('Solicitud externa de prueba');
        $this->actingAs($registrar)->get(route('correspondencia.external.edit', $external))->assertRedirect(route('correspondencia.external.show', $external));

        $this->actingAs($registrar)->delete(route('correspondencia.documents.derivations.cancel', [$external->document, $derivation]))->assertRedirect();
        $this->assertDatabaseHas('external_correspondences', ['id' => $external->id, 'status' => 'pending']);
    }

    public function test_user_without_ventanilla_permission_cannot_access_the_module(): void
    {
        [, $recipient] = $this->context();

        $this->actingAs($recipient)->get(route('correspondencia.external.index'))->assertForbidden();
    }

    private function context(): array
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Ventanilla Única', 'document_code' => 'VU', 'active' => true, 'root_guard' => 1]);
        $registrar = User::factory()->create(['office_id' => $office->id, 'is_admin' => true]);
        $recipient = User::factory()->create(['office_id' => $office->id, 'is_admin' => false]);
        $type = DocumentType::create(['name' => 'Documento externo', 'plural_name' => 'Documentos externos', 'abbreviation' => 'EXT', 'slug' => 'documento-externo', 'cite_pattern' => null, 'has_own_cite' => true, 'active' => true]);

        return [$registrar, $recipient, $type];
    }
}
