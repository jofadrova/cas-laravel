<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Illuminate\Support\Facades\Hash;
use Tests\CorrespondenciaTestCase as TestCase;

class OperationalModulesTest extends TestCase
{


    public function test_recipient_can_track_files_and_deadlines_but_outsider_cannot_see_the_route(): void
    {
        [$owner, $recipient, $outsider, $document, $office] = $this->context();
        $document->routeSheet()->create(['created_by' => $owner->id, 'sequence_number' => 1, 'route_number' => 'CIC/2026-00001', 'status' => 'created']);
        $document->files()->create(['uploaded_by' => $owner->id, 'original_name' => 'informe.pdf', 'path' => 'correspondencia/documents/1/informe.pdf', 'mime_type' => 'application/pdf', 'size' => 2048]);
        $document->derivations()->create(['created_by' => $owner->id, 'derived_to' => $recipient->id, 'target_office_id' => $office->id, 'type' => 'official', 'action' => 'Responder', 'instructions' => 'Atender con prioridad', 'urgent' => true, 'response_due_at' => today()->subDay(), 'status' => 'pending', 'received_at' => now(), 'received_by' => $recipient->id]);

        $this->actingAs($recipient)->get(route('correspondencia.tracking.index'))->assertOk()->assertSee('CIC/2026-00001');
        $this->actingAs($recipient)->get(route('correspondencia.digital-files.index'))->assertOk()->assertSee('informe.pdf');
        $this->actingAs($recipient)->get(route('correspondencia.alerts.index'))->assertOk()->assertSee('Vencido hace')->assertSee($document->cite);
        $this->actingAs($outsider)->get(route('correspondencia.tracking.index'))->assertOk()->assertDontSee('CIC/2026-00001');
    }

    public function test_cancelled_derivation_is_retained_for_traceability(): void
    {
        [$owner, $recipient, , $document, $office] = $this->context();
        $document->routeSheet()->create(['created_by' => $owner->id, 'sequence_number' => 1, 'route_number' => 'CIC/2026-00002', 'status' => 'created']);
        $derivation = $document->derivations()->create(['created_by' => $owner->id, 'derived_to' => $recipient->id, 'target_office_id' => $office->id, 'type' => 'official', 'action' => 'Revisar', 'instructions' => 'Revisar antecedentes', 'status' => 'sent']);

        $this->actingAs($owner)->delete(route('correspondencia.documents.derivations.cancel', [$document, $derivation]))->assertRedirect();

        $this->assertDatabaseHas('document_derivations', ['id' => $derivation->id, 'status' => 'cancelled', 'cancelled_by' => $owner->id]);
        $this->assertDatabaseHas('audit_logs', ['document_id' => $document->id, 'action' => 'document_derivation_cancelled']);
    }

    public function test_pending_tray_filters_by_the_selected_workflow_status(): void
    {
        [$owner, $recipient, , $document, $office] = $this->context();
        foreach (['Primera atención', 'Segunda atención'] as $instructions) {
            $document->derivations()->create([
                'created_by' => $owner->id,
                'derived_to' => $recipient->id,
                'target_office_id' => $office->id,
                'type' => 'official',
                'action' => 'Responder',
                'instructions' => $instructions,
                'status' => 'pending',
                'received_at' => now(),
                'received_by' => $recipient->id,
            ]);
        }

        $this->actingAs($recipient)
            ->get(route('correspondencia.pending', ['workflow_status' => 'pending']))
            ->assertOk()
            ->assertViewHas('derivations', fn ($derivations) => $derivations->total() === 2);
    }

    public function test_sent_tray_filters_urgent_derivations(): void
    {
        [$owner, $recipient, , $document, $office] = $this->context();
        foreach ([true, false] as $urgent) {
            $document->derivations()->create([
                'created_by' => $owner->id,
                'derived_to' => $recipient->id,
                'target_office_id' => $office->id,
                'type' => $urgent ? 'official' : 'copy',
                'action' => 'Responder',
                'instructions' => $urgent ? 'Atención inmediata' : 'Atención regular',
                'urgent' => $urgent,
                'status' => 'sent',
            ]);
        }

        $this->actingAs($owner)
            ->get(route('correspondencia.sent', ['priority' => 'urgent']))
            ->assertOk()
            ->assertViewHas('derivations', fn ($derivations) => $derivations->total() === 1);
    }

    public function test_user_can_update_documentary_preferences_without_changing_scas_password(): void
    {
        [$owner, $recipient] = $this->context();
        $this->actingAs($owner)->put(route('correspondencia.profile.update'), ['name' => 'Nombre Actualizado', 'email' => 'actualizado@example.test', 'compact_trays' => '1', 'email_alerts' => '1'])->assertRedirect();
        $this->actingAs($owner)->post(route('correspondencia.profile.recipients.store'), ['recipient_id' => $recipient->id])->assertRedirect();

        $owner->refresh();
        $this->assertNotSame('Nombre Actualizado', $owner->name);
        $this->assertTrue($owner->preferences['email_alerts']);
        $this->assertTrue(Hash::check('password', auth('web')->user()->password));
        $this->assertTrue($owner->frequentRecipients()->whereKey($recipient->id)->exists());
    }

    private function context(): array
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Sistemas', 'document_code' => 'SIS', 'active' => true, 'root_guard' => 1]);
        $owner = User::factory()->create(['office_id' => $office->id]);
        $recipient = User::factory()->create(['office_id' => $office->id]);
        $outsider = User::factory()->create(['office_id' => $office->id]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => '{tipo}-{correlativo}/{anio}', 'active' => true]);
        $document = Document::create(['document_type_id' => $type->id, 'office_id' => $office->id, 'created_by' => $owner->id, 'cite' => 'SIS-INF-0001/2026', 'document_date' => '2026-11-18', 'recipient_name' => $recipient->name, 'reference' => 'Seguimiento integral', 'status' => 'routed']);
        return [$owner, $recipient, $outsider, $document, $office];
    }
}
