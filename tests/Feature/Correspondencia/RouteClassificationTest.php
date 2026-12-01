<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;
use App\Correspondencia\Services\RouteNumberService;

use Illuminate\Support\Facades\DB;
use Tests\CorrespondenciaTestCase as TestCase;

class RouteClassificationTest extends TestCase
{


    public function test_internal_and_external_routes_have_independent_sequences(): void
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $service = app(RouteNumberService::class);

        [$internalOne] = DB::connection('correspondencia')->transaction(fn () => $service->next($institution, 2026, 'internal'));
        [$externalOne] = DB::connection('correspondencia')->transaction(fn () => $service->next($institution, 2026, 'external'));
        [$internalTwo] = DB::connection('correspondencia')->transaction(fn () => $service->next($institution, 2026, 'internal'));

        $this->assertSame('CIC/2026-00001', $internalOne);
        $this->assertSame('CIC-E/2026-00001', $externalOne);
        $this->assertSame('CIC/2026-00002', $internalTwo);
    }

    public function test_legacy_nur_or_nuri_can_be_registered_and_searched(): void
    {
        $institution = Institution::create(['name' => 'CICE', 'full_acronym' => 'CICE', 'route_code' => 'CIC', 'active' => true]);
        $office = Office::create(['institution_id' => $institution->id, 'name' => 'Sistemas', 'document_code' => 'SIS', 'active' => true, 'root_guard' => 1]);
        $admin = User::factory()->create(['office_id' => $office->id, 'is_admin' => true]);
        $type = DocumentType::create(['name' => 'Informe', 'plural_name' => 'Informes', 'abbreviation' => 'INF', 'slug' => 'informe', 'cite_pattern' => '{tipo}-{correlativo}/{anio}', 'active' => true]);
        $document = Document::create(['document_type_id' => $type->id, 'office_id' => $office->id, 'created_by' => $admin->id, 'cite' => 'SIS-INF-0001/2026', 'document_date' => '2026-11-18', 'recipient_name' => 'Destinatario', 'reference' => 'Documento migrado', 'status' => 'routed']);
        $document->routeSheet()->create(['created_by' => $admin->id, 'sequence_number' => 1, 'route_number' => 'CIC/2026-00001', 'kind' => 'internal', 'status' => 'created']);

        $this->actingAs($admin)->post(route('correspondencia.tracking.identifiers.store', $document), ['kind' => 'NURI', 'identifier' => 'I/2022-0042', 'issued_at' => '2022-06-10'])->assertRedirect();

        $this->assertDatabaseHas('document_route_identifiers', ['document_route_id' => $document->routeSheet->id, 'kind' => 'NURI', 'identifier' => 'I/2022-0042']);
        $this->actingAs($admin)->get(route('correspondencia.search', ['route' => 'I/2022-0042']))->assertOk()->assertSee($document->cite);
        $this->actingAs($admin)->get(route('correspondencia.tracking.index', ['q' => 'I/2022-0042']))->assertOk()->assertSee($document->cite);
    }
}
