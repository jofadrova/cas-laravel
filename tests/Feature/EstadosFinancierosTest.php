<?php

namespace Tests\Feature;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, User};
use App\Services\{ContabilizacionService, EstadosFinancierosService};
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class EstadosFinancierosTest extends TestCase
{
    private User $usuario;
    private $gestion;
    private $periodo;
    private array $cuentas = [];
    private array $f;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function ($t) { $t->id(); $t->string('name'); $t->timestamps(); });
        foreach (['2026_06_15_184042_create_permission_tables.php', '2026_08_03_120000_create_conta_cuentas_table.php', '2026_11_29_120000_create_conta_gestiones_table.php', '2026_11_29_130000_create_conta_comprobantes_table.php', '2026_11_29_140000_add_contabilizacion_comprobantes.php', '2026_11_29_150000_create_conta_integracion_tables.php', '2026_11_29_160000_add_socio_to_conta_detalles.php', '2026_11_29_170000_create_conta_cierres.php'] as $m) (require database_path('migrations/'.$m))->up();
        $this->seed(\Database\Seeders\ContabilidadPermissionSeeder::class);
        $this->usuario = User::create(['name' => 'Contador']);
        $this->gestion = ContaGestion::create(['nombre' => '2026', 'inicio' => '2026-01-01', 'fin' => '2026-12-31', 'creado_por' => $this->usuario->id]);
        $this->periodo = $this->gestion->periodos()->create(['inicio' => '2026-01-01', 'fin' => '2026-01-31', 'habilitado' => true]);
        foreach (['ACTIVO', 'PASIVO', 'PATRIMONIO', 'INGRESO', 'GASTO', 'ORDEN'] as $i => $tipo) {
            $this->cuentas[$tipo] = ContaCuenta::create(['codigo' => (string) ($i + 1), 'nombre' => $tipo, 'tipo' => $tipo, 'naturaleza' => in_array($tipo, ['ACTIVO', 'GASTO']) ? 'D' : 'A', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        }
        $this->f = ['gestion_id' => $this->gestion->id, 'desde' => '2026-01-01', 'hasta' => '2026-01-31', 'moneda' => 'BS'];
    }

    private function asiento(string $fecha, string $debe, string $haber, int $importe, string $moneda = 'B', bool $publicar = true): ContaComprobante
    {
        $c = ContaComprobante::create(['periodo_id' => $this->periodo->id, 'fecha' => $fecha, 'tipo' => 'TRASPASO', 'estado' => 'BORRADOR', 'glosa' => 'Prueba de estados', 'respaldo' => 'Respaldo', 'moneda' => $moneda, 'tipo_cambio' => $moneda === 'U' ? 7 : 1, 'creado_por' => $this->usuario->id]);
        $c->detalles()->createMany([['cuenta_id' => $this->cuentas[$debe]->id, 'debe' => $importe, 'haber' => 0], ['cuenta_id' => $this->cuentas[$haber]->id, 'debe' => 0, 'haber' => $importe]]);
        if ($publicar) app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        return $c->fresh();
    }

    public function test_balance_y_resultado_consolidado_moneda_original_y_reversion(): void
    {
        $this->asiento('2026-01-01', 'ACTIVO', 'PATRIMONIO', 1000);
        $this->asiento('2026-01-10', 'ACTIVO', 'INGRESO', 100);
        $this->asiento('2026-01-15', 'GASTO', 'ACTIVO', 40);
        $this->asiento('2026-01-15', 'ACTIVO', 'INGRESO', 10, 'U');
        $c = $this->asiento('2026-01-20', 'ACTIVO', 'INGRESO', 50);
        app(ContabilizacionService::class)->revertir($c->id, '2026-01-25', 'Corrección', $this->usuario->id);
        $this->asiento('2026-01-10', 'ACTIVO', 'INGRESO', 999, 'B', false);
        $s = app(EstadosFinancierosService::class);
        $r = $s->calcular($this->f);
        $this->assertSame(113000, $r['totales']['ACTIVO']);
        $this->assertSame(13000, $r['resultado']);
        $this->assertSame(0, $r['diferencia']);
        $this->assertSame(113000, $r['pasivoPatrimonio']);
        $this->assertSame(6000, $s->calcular(array_replace($this->f, ['moneda' => 'B']))['resultado']);
        $this->assertSame(1000, $s->calcular(array_replace($this->f, ['moneda' => 'U']))['resultado']);
        $this->assertSame(18000, $s->calcular(array_replace($this->f, ['hasta' => '2026-01-20']))['resultado']);
        $this->assertSame(3000, $s->calcular(array_replace($this->f, ['desde' => '2026-01-15', 'hasta' => '2026-01-15']))['resultado']);
        $this->assertTrue($s->calcular(array_replace($this->f, ['gestion_id' => 999]))['sinMovimientos']);
    }

    public function test_deficit_cuentas_regularizadoras_y_orden_sin_doble_conteo(): void
    {
        $this->asiento('2026-01-01', 'ACTIVO', 'PATRIMONIO', 1000);
        $contra = ContaCuenta::create(['codigo' => '1.1', 'nombre' => 'Regularizadora', 'tipo' => 'ACTIVO', 'naturaleza' => 'A', 'moneda' => 'B', 'nivel' => 2, 'acepta_movimientos' => true, 'estado' => true]);
        $this->cuentas['CONTRA'] = $contra;
        $this->asiento('2026-01-10', 'GASTO', 'CONTRA', 100);
        $this->asiento('2026-01-10', 'ORDEN', 'ORDEN', 500);
        $r = app(EstadosFinancierosService::class)->calcular($this->f);
        $this->assertSame(-10000, $r['resultado']);
        $this->assertSame(90000, $r['totales']['ACTIVO']);
        $this->assertSame(-10000, $r['grupos']['ACTIVO']->firstWhere('id', $contra->id)->centavos);
        $this->assertSame(0, $r['diferencia']);
        $this->assertTrue($r['grupos']->has('ORDEN'));
        // Una cuenta de agrupación no genera importes si no tiene líneas propias.
        $this->assertCount(2, $r['grupos']['ACTIVO']);
    }

    public function test_permisos_filtros_backend_y_vistas_sin_validacion_html(): void
    {
        $this->actingAs($this->usuario)->get(route('contabilidad.estados.balance-general'))->assertForbidden();
        $this->usuario->givePermissionTo(['contabilidad.estados.balance-general', 'contabilidad.estados.resultados']);
        $this->asiento('2026-01-01', 'ACTIVO', 'PATRIMONIO', 1000);
        $this->asiento('2026-01-10', 'ACTIVO', 'INGRESO', 100);
        foreach (['balance-general', 'resultados'] as $estado) {
            $respuesta = $this->get(route('contabilidad.estados.'.$estado, $this->f))->assertOk()->assertSee('100,00')->assertSee('novalidate', false);
            $this->assertDoesNotMatchRegularExpression('/<(?:input|select)\b[^>]*\s(?:required|min|max|pattern)(?:\s|=|>)/i', $respuesta->getContent());
        }
        $this->getJson(route('contabilidad.estados.resultados', ['hasta' => '2026-02-30']))->assertUnprocessable()->assertJsonValidationErrors('hasta');
        $this->getJson(route('contabilidad.estados.resultados', ['desde' => '2026-02-01', 'hasta' => '2026-01-01']))->assertUnprocessable()->assertJsonValidationErrors('hasta');
        $this->getJson(route('contabilidad.estados.balance-general', ['hasta' => '2027-01-01']))->assertUnprocessable()->assertJsonValidationErrors('hasta');
        $this->getJson(route('contabilidad.estados.resultados', ['gestion_id' => 999, 'moneda' => 'XYZ']))->assertUnprocessable()->assertJsonValidationErrors(['gestion_id', 'moneda']);
        $this->get(route('contabilidad.estados.balance-general', array_replace($this->f, ['desde' => '2026-01-09'])))->assertOk()->assertSee('1.100,00');
    }
}
