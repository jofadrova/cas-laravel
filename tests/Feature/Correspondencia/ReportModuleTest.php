<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;

use Illuminate\Support\Facades\DB;
use Tests\CorrespondenciaTestCase as TestCase;

class ReportModuleTest extends TestCase
{


    public function test_admin_can_open_operational_reports_and_export_filtered_csv(): void
    {
        [$admin, $recipient, $document] = $this->context();
        $document->routeSheet()->create(['created_by' => $admin->id, 'sequence_number' => 1, 'route_number' => 'CIC/2026-00001', 'status' => 'created']);
        $document->derivations()->create([
            'created_by' => $admin->id,
            'derived_to' => $recipient->id,
            'target_office_id' => $recipient->office_id,
            'type' => 'official',
            'action' => 'Atender',
            'instructions' => 'Atender prueba',
            'status' => 'pending',
            'received_at' => now(),
            'received_by' => $recipient->id,
        ]);
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $admin->id, 'action' => 'report_test', 'changes' => '{}', 'ip_address' => '127.0.0.1', 'created_at' => now()]);

        foreach (['index', 'documents', 'received', 'sent', 'pending-users', 'pending-offices', 'movements', 'route-sheets', 'general', 'custom', 'audit'] as $route) {
            $this->actingAs($admin)->get(route('correspondencia.reports.'.$route))->assertOk();
        }

        $response = $this->actingAs($admin)->get(route('correspondencia.reports.export', ['report' => 'documents', 'q' => 'INF-001']));
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString('INF-001/2026', $response->streamedContent());
    }

    public function test_user_without_reports_permission_is_rejected(): void
    {
        [, $recipient] = $this->context();

        $this->actingAs($recipient)->get(route('correspondencia.reports.index'))->assertForbidden();
    }

    private function context(): array
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Dirección General', 'document_code' => 'DG', 'active' => true, 'root_guard' => 1]);
        $admin = User::factory()->create(['office_id' => $office->id, 'is_admin' => true]);
        $recipient = User::factory()->create(['office_id' => $office->id, 'is_admin' => false]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => '{tipo}-{correlativo}/{anio}', 'active' => true]);
        $document = Document::create(['document_type_id' => $type->id, 'office_id' => $office->id, 'created_by' => $admin->id, 'recipient_user_id' => $recipient->id, 'cite' => 'INF-001/2026', 'document_date' => '2026-11-18', 'recipient_name' => $recipient->name, 'reference' => 'Reporte de prueba', 'status' => 'routed']);

        return [$admin, $recipient, $document];
    }
}
