<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CorrespondenciaTestCase as TestCase;

class DocumentCreationTest extends TestCase
{


    public function test_user_without_active_institutional_office_sees_an_alert_instead_of_a_403_page(): void
    {
        $user = User::factory()->create(['office_id' => null, 'is_admin' => true, 'active' => true]);

        $this->actingAs($user)->get(route('correspondencia.documents.create'))
            ->assertRedirect(route('correspondencia.dashboard'))
            ->assertSessionHas('error', 'Tu usuario necesita una oficina institucional activa. Solicita al administrador que revise tu asignación antes de crear un documento.');

        $this->get(route('correspondencia.dashboard'))
            ->assertOk()
            ->assertSee('Acción no disponible')
            ->assertSee('Solicita al administrador que revise tu asignación');
    }

    public function test_logged_user_is_not_available_and_cannot_be_sent_as_recipient(): void
    {
        [$user, $type] = $this->documentContext('{institucion}-{oficina}-{tipo}-{correlativo}/{anio}');
        User::factory()->create(['office_id' => $user->office_id, 'active' => true, 'is_admin' => false]);

        $this->actingAs($user)->get(route('correspondencia.documents.create'))
            ->assertOk()
            ->assertViewHas('recipients', fn ($recipients) => ! $recipients->contains('id', $user->id));

        $this->actingAs($user)->post(route('correspondencia.documents.store'), [
            'document_type_id' => $type->id,
            'document_date' => '2026-08-09',
            'recipient_user_id' => $user->id,
            'reference' => 'Documento dirigido al mismo remitente',
        ])->assertSessionHasErrors('recipient_user_id');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_it_generates_a_sequential_cite_and_stores_a_digital_file(): void
    {
        Storage::fake('local');
        [$user, $type] = $this->documentContext('{institucion}-{oficina}-{tipo}-{rubrica}-{correlativo}/{anio}');
        $recipient = User::factory()->create(['office_id' => $user->office_id, 'active' => true, 'is_admin' => false]);

        $response = $this->actingAs($user)->post(route('correspondencia.documents.store'), [
            'document_type_id' => $type->id,
            'document_date' => '2026-08-09',
            'recipient_user_id' => $recipient->id,
            'reference' => 'Informe mensual de actividades',
            'page_count' => 3,
        ]);

        $document = Document::firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('correspondencia.documents.compose', $document));
        $this->assertSame('CICE-DAF-INF-JAP-0001/2026', $document->cite);

        $this->actingAs($user)->put(route('correspondencia.documents.compose.update', $document), [
            'content_html' => '<p>Informe mensual de actividades.</p>',
            'create_route' => '0',
            'digital_file' => UploadedFile::fake()->create('informe.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('correspondencia.documents.show', $document));
        $this->assertDatabaseHas('document_files', ['document_id' => $document->id, 'original_name' => 'informe.pdf']);
        Storage::disk('local')->assertExists($document->files()->firstOrFail()->path);

        $this->actingAs($user)->post(route('correspondencia.documents.store'), [
            'document_type_id' => $type->id,
            'document_date' => '2026-08-09',
            'recipient_user_id' => $recipient->id,
            'reference' => 'Segundo informe',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documents', ['cite' => 'CICE-DAF-INF-JAP-0002/2026']);
    }

    public function test_a_type_with_own_cite_requires_and_preserves_it(): void
    {
        [$user, $type] = $this->documentContext(null, true);
        $recipient = User::factory()->create(['office_id' => $user->office_id, 'active' => true, 'is_admin' => false]);

        $this->actingAs($user)->post(route('correspondencia.documents.store'), [
            'document_type_id' => $type->id,
            'document_date' => '2026-08-09',
            'recipient_user_id' => $recipient->id,
            'reference' => 'Documento externo',
        ])->assertSessionHasErrors('own_cite');

        $this->actingAs($user)->post(route('correspondencia.documents.store'), [
            'document_type_id' => $type->id,
            'document_date' => '2026-08-09',
            'own_cite' => 'EXT-458/2026',
            'recipient_user_id' => $recipient->id,
            'reference' => 'Documento externo',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('documents', ['cite' => 'EXT-458/2026', 'sequence_number' => null]);
    }

    private function documentContext(?string $pattern, bool $ownCite = false): array
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Dirección Administrativa', 'document_code' => 'DAF', 'active' => true, 'root_guard' => 1]);
        $user = User::factory()->create(['office_id' => $office->id, 'rubric' => 'JAP', 'active' => true, 'is_admin' => false]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => $pattern, 'has_own_cite' => $ownCite, 'active' => true]);
        $user->permittedDocumentTypes()->attach($type->id, ['assigned_by' => $user->id]);
        return [$user, $type];
    }
}
