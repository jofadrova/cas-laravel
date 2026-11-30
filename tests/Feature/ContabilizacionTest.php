<?php

namespace Tests\Feature;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, User};
use App\Services\ContabilizacionService;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContabilizacionTest extends TestCase
{
    private User $usuario;
    private $periodo;
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function ($t) { $t->id(); $t->string('name'); $t->timestamps(); });
        foreach (['2026_06_15_184042_create_permission_tables.php', '2026_08_03_120000_create_conta_cuentas_table.php', '2026_11_29_120000_create_conta_gestiones_table.php', '2026_11_29_130000_create_conta_comprobantes_table.php', '2026_11_29_140000_add_contabilizacion_comprobantes.php', '2026_11_29_150000_create_conta_integracion_tables.php', '2026_11_29_160000_add_socio_to_conta_detalles.php', '2026_11_29_170000_create_conta_cierres.php'] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
        $this->seed(\Database\Seeders\ContabilidadPermissionSeeder::class);
        $this->usuario = User::create(['name' => 'Contador']);
        $g = ContaGestion::create(['nombre' => '2026', 'inicio' => '2026-01-01', 'fin' => '2026-12-31', 'creado_por' => $this->usuario->id]);
        $this->periodo = $g->periodos()->create(['inicio' => '2026-01-01', 'fin' => '2026-01-31', 'habilitado' => true]);
    }
    private function borrador(): ContaComprobante
    {
        $cuenta = ContaCuenta::firstOrCreate(['codigo' => '1'], ['nombre' => 'Caja', 'tipo' => 'ACTIVO', 'naturaleza' => 'D', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        $c = ContaComprobante::create(['periodo_id' => $this->periodo->id, 'fecha' => '2026-01-10', 'tipo' => 'INGRESO', 'estado' => 'BORRADOR', 'glosa' => 'Prueba', 'respaldo' => 'Recibo 1', 'moneda' => 'U', 'tipo_cambio' => 6.96, 'creado_por' => $this->usuario->id]);
        $c->detalles()->createMany([
            ['cuenta_id' => $cuenta->id, 'debe' => 100, 'haber' => 0],
            ['cuenta_id' => $cuenta->id, 'debe' => 0, 'haber' => 100],
        ]);
        return $c;
    }
    public function test_contabilizacion_numeracion_reversion_y_permisos(): void
    {
        $c = $this->borrador();
        $this->actingAs($this->usuario)->post(route('contabilidad.comprobantes.contabilizar', $c))->assertForbidden();
        $this->usuario->givePermissionTo(['contabilidad.comprobantes.ver', 'contabilidad.comprobantes.editar', 'contabilidad.comprobantes.contabilizar', 'contabilidad.comprobantes.revertir']);
        $this->post(route('contabilidad.comprobantes.contabilizar', $c))->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('G'.$this->periodo->gestion_id.'-INGRESO-000001', $c->numero);
        $this->assertEquals(696, $c->detalles->sum('debe_bs'));
        $this->get(route('contabilidad.comprobantes.edit', $c))->assertForbidden();
        $this->post(route('contabilidad.comprobantes.contabilizar', $c))->assertSessionHasErrors('comprobante');
        $otro = app(ContabilizacionService::class)->contabilizar($this->borrador()->id, $this->usuario->id);
        $this->assertEquals(2, $otro->correlativo);
        $this->post(route('contabilidad.comprobantes.revertir', $c), ['fecha' => '2026-01-11', 'motivo' => 'Corrección de registro'])->assertSessionHasNoErrors();
        $r = $c->reversion()->firstOrFail();
        $this->assertSame('REVERTIDO', $c->fresh()->estado);
        $this->assertEquals($c->detalles->first()->debe_bs, $r->detalles->first()->haber_bs);
        $this->assertEquals(3, ContaComprobante::contabilizados()->count());
        $this->assertDatabaseCount('conta_comprobante_eventos', 4);
        $this->post(route('contabilidad.comprobantes.revertir', $c), ['fecha' => '2026-01-11', 'motivo' => 'Intento duplicado'])->assertSessionHasErrors('comprobante');
        $this->get(route('contabilidad.comprobantes.show', $c))->assertOk()->assertSee($r->numero);
    }
    public function test_periodo_bloqueado_no_asigna_numero(): void
    {
        $c = $this->borrador();
        $this->periodo->update(['habilitado' => false]);
        try { app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id); $this->fail('Debió rechazar el período.'); }
        catch (ValidationException $e) { $this->assertNull($c->fresh()->numero); }
    }
    public function test_apertura_saldos_duplicados_y_sustitucion(): void
    {
        $this->usuario->givePermissionTo(['contabilidad.comprobantes.ver', 'contabilidad.comprobantes.editar']);
        $this->actingAs($this->usuario);
        $c = $this->borrador();
        $patrimonio = ContaCuenta::create(['codigo' => '3', 'nombre' => 'Capital social', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'A', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        $c->detalles()->orderByDesc('id')->first()->update(['cuenta_id' => $patrimonio->id]);
        $datos = [
            'fecha' => '2026-01-02', 'tipo' => 'APERTURA', 'moneda' => 'U', 'tipo_cambio' => 6.96,
            'glosa' => 'Balance de apertura', 'respaldo' => 'Balance aprobado',
            'detalles' => $c->detalles->map(fn ($d) => $d->only(['cuenta_id', 'debe', 'haber']))->all(),
        ];
        $this->post(route('contabilidad.comprobantes.store'), $datos)->assertSessionHasErrors('fecha');
        $datos['fecha'] = '2026-01-01';
        $this->post(route('contabilidad.comprobantes.store'), $datos)->assertSessionHasNoErrors();
        $apertura = ContaComprobante::where('tipo', 'APERTURA')->firstOrFail();
        $this->post(route('contabilidad.comprobantes.store'), $datos)->assertSessionHasErrors('tipo');
        $servicio = app(ContabilizacionService::class);
        $apertura = $servicio->contabilizar($apertura->id, $this->usuario->id);
        $this->assertStringContainsString('-APERTURA-000001', $apertura->numero);
        $this->assertEquals(696, $apertura->detalles->sum('debe_bs'));
        try { $servicio->revertir($apertura->id, '2026-01-02', 'Corrección de apertura', $this->usuario->id); $this->fail('Reversión fuera de fecha.'); }
        catch (ValidationException $e) { $this->assertSame('CONTABILIZADO', $apertura->fresh()->estado); }
        $servicio->revertir($apertura->id, '2026-01-01', 'Corrección de apertura', $this->usuario->id);
        $this->post(route('contabilidad.comprobantes.store'), $datos)->assertSessionHasNoErrors();
        $this->assertEquals(1, ContaComprobante::where('tipo', 'APERTURA')->where('estado', 'BORRADOR')->count());
        $this->get(route('contabilidad.gestiones.show', $this->periodo->gestion_id))->assertOk()->assertSee('Saldos iniciales');
        $this->get(route('contabilidad.gestiones.apertura', $this->periodo->gestion_id))->assertOk()->assertSee('2026-01-01');
    }
    public function test_apertura_rechaza_cuentas_de_resultados_y_repetidas(): void
    {
        $c = $this->borrador();
        $c->update(['tipo' => 'APERTURA', 'fecha' => '2026-01-01']);
        $servicio = app(ContabilizacionService::class);
        try { $servicio->contabilizar($c->id, $this->usuario->id); $this->fail('Cuenta repetida.'); }
        catch (ValidationException $e) { $this->assertNull($c->fresh()->numero); }
        $ingreso = ContaCuenta::create(['codigo' => '4', 'nombre' => 'Intereses', 'tipo' => 'INGRESO', 'naturaleza' => 'A', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        $c->detalles()->orderByDesc('id')->first()->update(['cuenta_id' => $ingreso->id]);
        try { $servicio->contabilizar($c->id, $this->usuario->id); $this->fail('Cuenta de resultados.'); }
        catch (ValidationException $e) { $this->assertNull($c->fresh()->numero); }
    }
    public function test_desbalance_revierte_todos_los_cambios(): void
    {
        $c = $this->borrador();
        $c->detalles()->first()->update(['debe' => 90]);
        try { app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id); $this->fail('Debió rechazar el desbalance.'); }
        catch (ValidationException $e) {
            $this->assertNull($c->fresh()->numero);
            $this->assertNull($c->detalles()->first()->debe_bs);
            $this->assertDatabaseCount('conta_comprobante_eventos', 0);
        }
    }
}
