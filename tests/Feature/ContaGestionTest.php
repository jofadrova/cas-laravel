<?php

namespace Tests\Feature;

use App\Models\ContaGestion;
use App\Models\ContaPeriodo;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContaGestionTest extends TestCase
{
    public function test_gestion_periodos_superposicion_y_trazabilidad(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        foreach (['2026_06_15_184042_create_permission_tables.php', '2026_08_03_120000_create_conta_cuentas_table.php', '2026_11_29_120000_create_conta_gestiones_table.php', '2026_11_29_130000_create_conta_comprobantes_table.php', '2026_11_29_140000_add_contabilizacion_comprobantes.php', '2026_11_29_150000_create_conta_integracion_tables.php', '2026_11_29_160000_add_socio_to_conta_detalles.php', '2026_11_29_170000_create_conta_cierres.php'] as $m) (require database_path('migrations/'.$m))->up();
        $this->seed(\Database\Seeders\ContabilidadPermissionSeeder::class);
        $user = new User;
        $user->name = 'Contabilidad';
        $user->save();
        $this->actingAs($user);
        $this->post(route('contabilidad.gestiones.store'), [
            'nombre' => 'Gestión 2026', 'inicio' => '2026-01-01', 'fin' => '2026-12-31',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $gestion = ContaGestion::firstOrFail();
        $this->assertSame(12, $gestion->periodos()->count());
        $this->assertFalse(ContaPeriodo::paraFecha('2026-02-01')->exists());
        $periodo = $gestion->periodos()->first();
        $url = route('contabilidad.gestiones.periodos.estado', [$gestion, $periodo]);
        $this->patch($url, ['habilitado' => 1, 'motivo' => 'Apertura de enero'])->assertSessionHasNoErrors();
        $this->assertTrue(ContaPeriodo::paraFecha('2026-01-31')->exists());
        $this->patch($url, ['habilitado' => 0, 'motivo' => 'Revisión de registros'])->assertSessionHasNoErrors();
        $this->assertFalse(ContaPeriodo::paraFecha('2026-01-31')->exists());
        $this->assertDatabaseCount('conta_periodo_cambios', 2);
        $this->post(route('contabilidad.gestiones.store'), [
            'nombre' => 'Superpuesta', 'inicio' => '2026-12-31', 'fin' => '2027-01-31',
        ])->assertSessionHasErrors('inicio');
        $this->assertDatabaseCount('conta_gestiones', 1);
        $this->get(route('contabilidad.gestiones.show', $gestion))->assertOk();
        $this->get(route('contabilidad.gestiones.index'))->assertOk();
    }
}
