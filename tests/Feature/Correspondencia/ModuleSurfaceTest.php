<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\User;
use Tests\CorrespondenciaTestCase;

class ModuleSurfaceTest extends CorrespondenciaTestCase
{
    public function test_module_navigation_and_configuration_render_inside_scas(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $this->actingAs($user);
        foreach (['dashboard', 'documents.index', 'documents.create', 'inbox', 'pending', 'sent', 'archive', 'tracking.index', 'digital-files.index', 'alerts.index', 'search', 'external.index', 'external.create', 'external.pending', 'external.received', 'external.sent', 'reports.index', 'reports.pending-users', 'reports.pending-offices', 'admin.institutions.index', 'admin.institutions.create', 'admin.organization', 'admin.document-types.index', 'admin.document-types.create', 'admin.audit', 'admin.settings'] as $name) {
            $this->get(route('correspondencia.'.$name))->assertOk()->assertSee('CAS R.L.')->assertSee('correspondencia/css/cice.css', false);
        }
    }

    public function test_route_sheet_print_contains_signed_qr_and_public_verification(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => '{tipo}-{correlativo}/{anio}', 'active' => true]);
        $document = Document::create(['document_type_id' => $type->id, 'office_id' => $user->office_id, 'created_by' => $user->id, 'cite' => 'INF-0001/2026', 'document_date' => '2026-11-30', 'recipient_name' => 'Destinatario', 'reference' => 'Prueba de hoja de ruta', 'status' => 'routed']);
        $document->routeSheet()->create(['created_by' => $user->id, 'sequence_number' => 1, 'route_number' => 'CAS/2026-00001', 'kind' => 'internal', 'status' => 'created']);
        $document->derivations()->create(['created_by' => $user->id, 'derived_to' => $user->id, 'target_office_id' => $user->office_id, 'type' => 'official', 'action' => 'Atender', 'instructions' => 'Revisar', 'status' => 'sent']);
        $response = $this->actingAs($user)->get(route('correspondencia.documents.route-sheet.print', $document))->assertOk()->assertSee('<svg', false);
        $url = $response->viewData('verificationUrl');
        auth('web')->logout();
        $this->get($url)->assertOk()->assertViewHas('isAuthentic', true);
        $this->get($url.'&alterado=1')->assertForbidden();
    }
}
