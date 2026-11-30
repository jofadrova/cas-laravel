<?php
namespace Tests\Feature;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, User};
use App\Services\{CierreContableService, ContabilizacionService, EstadosFinancierosService, LibrosContablesService};
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CierreContableTest extends TestCase
{
    private $usuario;
    private $gestion;
    private array $cuentas;
    private array $datos;
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 1, 10));
        Schema::create('users', function ($t) { $t->id(); $t->string('name'); $t->timestamps(); });
        foreach (['2026_06_15_184042_create_permission_tables.php', '2026_08_03_120000_create_conta_cuentas_table.php', '2026_11_29_120000_create_conta_gestiones_table.php', '2026_11_29_130000_create_conta_comprobantes_table.php', '2026_11_29_140000_add_contabilizacion_comprobantes.php', '2026_11_29_150000_create_conta_integracion_tables.php', '2026_11_29_160000_add_socio_to_conta_detalles.php', '2026_11_29_170000_create_conta_cierres.php'] as $m) (require database_path('migrations/'.$m))->up();
        $this->seed(\Database\Seeders\ContabilidadPermissionSeeder::class);
        Schema::create('socios', function ($t) { $t->id(); $t->string('nombres'); $t->string('paterno'); $t->string('materno'); });
        Schema::create('solicitudes', function ($t) { $t->id('id_solicitud'); $t->integer('ide_per'); });
        Schema::create('cuotas_solicitud', function ($t) { $t->id(); $t->integer('id_solicitud'); });
        Schema::create('pagos_cuotas', function ($t) { $t->id(); $t->integer('id_pago'); $t->integer('id_cuota_solicitud'); });
        Schema::create('amortizaciones_capital', function ($t) { $t->id(); $t->integer('id_pago'); $t->integer('id_solicitud'); });
        DB::table('socios')->insert(['id' => 1, 'nombres' => 'Ana', 'paterno' => 'Pérez', 'materno' => 'Lima']);
        $this->usuario = User::create(['name' => 'Contador']);
        $this->gestion = ContaGestion::create(['nombre' => '2026', 'inicio' => '2026-01-01', 'fin' => '2026-12-31', 'creado_por' => $this->usuario->id]);
        for ($mes = 1; $mes <= 12; $mes++) { $inicio = \Carbon\Carbon::create(2026, $mes, 1); $this->gestion->periodos()->create(['inicio' => $inicio->toDateString(), 'fin' => $inicio->endOfMonth()->toDateString(), 'habilitado' => true]); }
        foreach (['ACTIVO', 'PATRIMONIO', 'INGRESO', 'GASTO'] as $i => $tipo) $this->cuentas[$tipo] = ContaCuenta::create(['codigo' => (string) ($i+1), 'nombre' => $tipo, 'tipo' => $tipo, 'naturaleza' => in_array($tipo, ['ACTIVO', 'GASTO']) ? 'D' : 'A', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        $this->datos = ['nombre_siguiente' => '2027', 'fin_siguiente' => '2027-12-31', 'motivo' => 'Cierre autorizado por el responsable contable', 'confirmar' => 1, 'cuenta_resultado_b' => $this->cuentas['PATRIMONIO']->id, 'cuenta_resultado_u' => $this->cuentas['PATRIMONIO']->id];
    }
    private function asiento(string $haber, int $monto, string $moneda = 'B', float $tc = 1, bool $publicar = true): ContaComprobante
    {
        $c = ContaComprobante::create(['periodo_id' => $this->gestion->periodos()->first()->id, 'fecha' => '2026-01-10', 'tipo' => 'INGRESO', 'estado' => 'BORRADOR', 'moneda' => $moneda, 'tipo_cambio' => $tc, 'glosa' => 'Prueba', 'respaldo' => 'Documento', 'creado_por' => $this->usuario->id]);
        $c->detalles()->createMany([['cuenta_id' => $this->cuentas['ACTIVO']->id, 'socio_id' => 1, 'debe' => $monto, 'haber' => 0], ['cuenta_id' => $this->cuentas[$haber]->id, 'debe' => 0, 'haber' => $monto]]);
        if ($publicar) app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        return $c->fresh();
    }
    public function test_cierre_apertura_moneda_historica_auxiliares_y_bloqueo(): void
    {
        $original = $this->asiento('PATRIMONIO', 1000);
        $this->asiento('INGRESO', 100);
        $this->asiento('INGRESO', 100, 'U', 6.96);
        $this->asiento('INGRESO', 100, 'U', 7.1);
        $f = ['gestion_id' => $this->gestion->id, 'desde' => '2026-01-01', 'hasta' => '2026-12-31', 'moneda' => 'BS'];
        $antes = app(EstadosFinancierosService::class)->calcular($f);
        $id = app(CierreContableService::class)->ejecutar($this->gestion->id, $this->datos, $this->usuario->id);
        $destino = DB::table('conta_cierres')->where('id', $id)->value('gestion_siguiente_id');
        $this->assertNotNull($this->gestion->fresh()->cerrada_at);
        $this->assertEquals(0, $this->gestion->periodos()->where('habilitado', true)->count());
        $aperturas = ContaComprobante::where('cierre_id', $id)->where('tipo', 'APERTURA')->get();
        $this->assertCount(3, $aperturas);
        $this->assertSame([6.96, 7.1], $aperturas->where('moneda', 'U')->pluck('tipo_cambio')->map(fn ($v) => (float) $v)->values()->all());
        $despues = app(EstadosFinancierosService::class)->calcular(['gestion_id' => $destino, 'desde' => '2027-01-01', 'hasta' => '2027-12-31', 'moneda' => 'BS']);
        $this->assertSame($antes['totales']['ACTIVO'], $despues['totales']['ACTIVO']);
        $this->assertSame(0, $despues['resultado']);
        $this->assertSame(0, $despues['diferencia']);
        $this->assertSame($antes['resultado'], app(EstadosFinancierosService::class)->calcular($f + ['excluir_cierre' => true])['resultado']);
        $this->assertSame(0, app(EstadosFinancierosService::class)->calcular($f)['resultado']);
        $aux = app(LibrosContablesService::class)->libro(['gestion_id' => $destino, 'desde' => '2027-01-01', 'hasta' => '2027-12-31', 'moneda' => 'BS', 'socio_id' => 1, 'cuenta_id' => $this->cuentas['ACTIVO']->id])->get();
        $this->assertEquals(2506, $aux->sum('debe'));
        try { app(CierreContableService::class)->ejecutar($this->gestion->id, $this->datos, $this->usuario->id); $this->fail('Duplicado'); } catch (ValidationException $e) { $this->assertDatabaseCount('conta_cierres', 1); }
        try { app(ContabilizacionService::class)->revertir($original->id, '2027-01-10', 'Corrección', $this->usuario->id); $this->fail('Gestión cerrada'); } catch (ValidationException $e) { $this->assertStringContainsString('cerrada', $e->getMessage()); }
        try { app(ContabilizacionService::class)->revertir($aperturas->first()->id, '2027-01-01', 'Corrección', $this->usuario->id); $this->fail('Apertura automática'); } catch (ValidationException $e) { $this->assertStringContainsString('individual', $e->getMessage()); }
        $this->actingAs($this->usuario)->patch(route('contabilidad.gestiones.periodos.estado', [$this->gestion, $this->gestion->periodos()->first()]), ['habilitado' => 1, 'motivo' => 'Reabrir período'])->assertSessionHasErrors('habilitado');
    }
    public function test_errores_revierten_todo_el_proceso_y_no_cierran_anticipadamente(): void
    {
        $this->asiento('INGRESO', 100);
        $datos = array_replace($this->datos, ['cuenta_resultado_b' => null]);
        try { app(CierreContableService::class)->ejecutar($this->gestion->id, $datos, $this->usuario->id); $this->fail('Sin cuenta'); } catch (ValidationException $e) { $this->assertDatabaseCount('conta_cierres', 0); }
        $this->assertDatabaseCount('conta_gestiones', 1);
        $this->assertNull($this->gestion->fresh()->cerrada_at);
        $this->assertDatabaseCount('conta_comprobantes', 1);
        $this->travelTo(now()->setDate(2026, 11, 29));
        try { app(CierreContableService::class)->ejecutar($this->gestion->id, $this->datos, $this->usuario->id); $this->fail('Cierre anticipado'); } catch (ValidationException $e) { $this->assertStringContainsString('antes', $e->getMessage()); }
        $this->travelTo(now()->setDate(2027, 1, 10));
        $this->asiento('INGRESO', 20, 'B', 1, false);
        try { app(CierreContableService::class)->ejecutar($this->gestion->id, $this->datos, $this->usuario->id); $this->fail('Borrador'); } catch (ValidationException $e) { $this->assertStringContainsString('borrador', $e->getMessage()); }
    }
    public function test_permisos_confirmacion_y_vista(): void
    {
        $this->asiento('PATRIMONIO', 100);
        $this->actingAs($this->usuario)->get(route('contabilidad.cierres.show', $this->gestion))->assertForbidden();
        $this->usuario->givePermissionTo('contabilidad.cierres.ver');
        $this->post(route('contabilidad.cierres.store', $this->gestion), $this->datos)->assertForbidden();
        $this->usuario->givePermissionTo('contabilidad.cierres.ejecutar');
        $this->get(route('contabilidad.cierres.show', $this->gestion))->assertOk()->assertSee('novalidate', false);
        $this->postJson(route('contabilidad.cierres.store', $this->gestion), array_replace($this->datos, ['confirmar' => 0]))->assertUnprocessable()->assertJsonValidationErrors('confirmar');
        $this->post(route('contabilidad.cierres.store', $this->gestion), $this->datos)->assertSessionHasNoErrors();
        $this->get(route('contabilidad.cierres.show', $this->gestion))->assertOk()->assertSee('Asientos del cierre y apertura');
    }
    public function test_destino_ocupado_no_se_sobrescribe_y_deficit_se_traslada(): void
    {
        $this->asiento('PATRIMONIO', 1000);
        $gasto = $this->asiento('GASTO', 30, 'B', 1, false);
        foreach ($gasto->detalles as $linea) $linea->update(['debe' => $linea->haber, 'haber' => $linea->debe]);
        app(ContabilizacionService::class)->contabilizar($gasto->id, $this->usuario->id);
        $destino = ContaGestion::create(['nombre' => '2027', 'inicio' => '2027-01-01', 'fin' => '2027-12-31', 'creado_por' => $this->usuario->id]);
        $p = $destino->periodos()->create(['inicio' => '2027-01-01', 'fin' => '2027-01-31', 'habilitado' => false]);
        $datos = $this->datos + ['gestion_siguiente_id' => $destino->id];
        $borrador = ContaComprobante::create(['periodo_id' => $p->id, 'fecha' => '2027-01-01', 'tipo' => 'APERTURA', 'estado' => 'BORRADOR', 'moneda' => 'B', 'tipo_cambio' => 1, 'glosa' => 'Prueba', 'respaldo' => 'Doc', 'creado_por' => $this->usuario->id]);
        try { app(CierreContableService::class)->ejecutar($this->gestion->id, $datos, $this->usuario->id); $this->fail('Destino ocupado'); } catch (ValidationException $e) { $this->assertStringContainsString('vacía', $e->getMessage()); }
        $this->assertDatabaseCount('conta_cierres', 0);
        $this->assertNotNull($borrador->fresh());
        $borrador->delete(); // Solo fixture SQLite: simula destino aún sin operaciones.
        app(CierreContableService::class)->ejecutar($this->gestion->id, $datos, $this->usuario->id);
        $r = app(EstadosFinancierosService::class)->calcular(['gestion_id' => $destino->id, 'desde' => '2027-01-01', 'hasta' => '2027-12-31', 'moneda' => 'BS']);
        $this->assertSame(97000, $r['totales']['ACTIVO']);
        $this->assertSame(97000, $r['totales']['PATRIMONIO']);
        $this->assertSame(0, $r['diferencia']);
    }
}
