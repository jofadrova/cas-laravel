<?php

namespace Tests\Feature;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, User};
use App\Services\{ContabilizacionService, LibrosContablesService};
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class LibrosContablesTest extends TestCase
{
    private User $usuario;
    private $gestion;
    private $periodo;
    private $activo;
    private $capital;
    private array $f;

    protected function setUp(): void
    {
        parent::setUp();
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
        $this->periodo = $this->gestion->periodos()->create(['inicio' => '2026-01-01', 'fin' => '2026-01-31', 'habilitado' => true]);
        $this->activo = ContaCuenta::create(['codigo' => '1', 'nombre' => 'Cartera', 'tipo' => 'ACTIVO', 'naturaleza' => 'D', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        $this->capital = ContaCuenta::create(['codigo' => '3', 'nombre' => 'Capital', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'A', 'moneda' => 'M', 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
        $this->f = ['gestion_id' => $this->gestion->id, 'desde' => '2026-01-05', 'hasta' => '2026-01-31', 'moneda' => 'BS', 'cuenta_id' => null, 'socio_id' => null];
    }

    private function asiento(string $fecha, int $monto, string $moneda = 'B', bool $publicar = true, ?int $socio = null): ContaComprobante
    {
        $c = ContaComprobante::create(['periodo_id' => $this->periodo->id, 'fecha' => $fecha, 'tipo' => $fecha === '2026-01-01' ? 'APERTURA' : 'INGRESO', 'estado' => 'BORRADOR', 'moneda' => $moneda, 'tipo_cambio' => $moneda === 'U' ? 7 : 1, 'glosa' => 'Movimiento prueba', 'respaldo' => 'Orden', 'creado_por' => $this->usuario->id]);
        $c->detalles()->createMany([['cuenta_id' => $this->activo->id, 'debe' => $monto, 'haber' => 0, 'socio_id' => $socio], ['cuenta_id' => $this->capital->id, 'debe' => 0, 'haber' => $monto, 'socio_id' => $socio]]);
        if ($publicar) app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        return $c->fresh();
    }

    public function test_libros_excluyen_borradores_separan_moneda_y_compensan_reversion(): void
    {
        $this->asiento('2026-01-01', 1000);
        $c = $this->asiento('2026-01-10', 100);
        $this->asiento('2026-01-15', 200, 'U');
        $this->asiento('2026-01-10', 999, 'B', false);
        app(ContabilizacionService::class)->revertir($c->id, '2026-01-20', 'Corrección prueba', $this->usuario->id);
        $s = app(LibrosContablesService::class);
        $this->assertCount(6, $s->libro($this->f)->get());
        $balance = $s->balance($this->f)->get()->keyBy('cuenta_id');
        $this->assertEquals(1000, $balance[$this->activo->id]->inicial);
        $this->assertEquals(1500, $balance[$this->activo->id]->debe);
        $this->assertEquals(100, $balance[$this->activo->id]->haber);
        $this->assertEquals(2400, $balance[$this->activo->id]->saldo);
        $this->assertEquals(0, $balance->sum('saldo'));
        $this->assertEquals(1000, $s->balance(array_replace($this->f, ['moneda' => 'B']))->where('cuenta_id', $this->activo->id)->value('saldo'));
        $this->assertEquals(200, $s->balance(array_replace($this->f, ['moneda' => 'U']))->where('cuenta_id', $this->activo->id)->value('saldo'));
        $this->assertEquals(2500, $s->balance(array_replace($this->f, ['hasta' => '2026-01-15']))->where('cuenta_id', $this->activo->id)->value('saldo'));
        $this->assertCount(0, $s->libro(array_replace($this->f, ['gestion_id' => 999]))->get());
    }

    public function test_auxiliar_identifica_titular_y_reversion_y_no_reinicia_paginacion(): void
    {
        $this->asiento('2026-01-01', 1000, 'B', true, 1);
        for ($i = 0; $i < 35; $i++) $this->asiento('2026-01-10', 1, 'B', true, 1);
        $c = $this->asiento('2026-01-11', 20);
        DB::table('solicitudes')->insert(['id_solicitud' => 1, 'ide_per' => 1]);
        $op = DB::table('conta_integracion_operaciones')->insertGetId(['operacion' => 'PRESTAMO', 'origen_id' => 1, 'comprobante_id' => $c->id]);
        $c->update(['integracion_id' => $op]);
        app(ContabilizacionService::class)->revertir($c->id, '2026-01-20', 'Corrección', $this->usuario->id);
        $f = array_replace($this->f, ['cuenta_id' => $this->activo->id, 'socio_id' => 1]);
        $s = app(LibrosContablesService::class);
        $filas = $s->libro($f)->get();
        $this->assertCount(37, $filas);
        $this->assertEquals(1031, $s->libro($f)->paginate(30, ['*'], 'page', 2)->first()->saldo);
        $this->assertEquals(1035, $filas->last()->saldo);
        $this->assertEquals('Ana', $filas->last()->nombres);
        $this->assertCount(0, $s->libro(array_replace($f, ['socio_id' => 2]))->get());
        $this->asiento('2026-01-21', 10);
        $this->assertCount(1, $s->libro(array_replace($f, ['socio_id' => null, 'sin_asociado' => true]))->get());
    }

    public function test_permisos_filtros_y_vistas(): void
    {
        $this->actingAs($this->usuario)->get(route('contabilidad.libros.diario'))->assertForbidden();
        foreach (['diario', 'mayor', 'auxiliares', 'balance'] as $libro) $this->usuario->givePermissionTo('contabilidad.libros.'.$libro);
        $this->asiento('2026-01-10', 100, 'B', true, 1);
        foreach (['diario', 'mayor', 'auxiliares', 'balance'] as $libro) {
            $this->get(route('contabilidad.libros.'.$libro, array_replace($this->f, ['cuenta_id' => $this->activo->id, 'socio_id' => 1])))
                ->assertOk()->assertSee('100,00');
        }
        $this->get(route('contabilidad.libros.mayor'))->assertOk()->assertSee('Seleccione una cuenta');
        $this->get(route('contabilidad.libros.diario', ['gestion_id' => $this->gestion->id, 'desde' => '2025-01-01']))->assertSessionHasErrors('desde');
        $this->get(route('contabilidad.libros.diario', ['moneda' => 'XYZ']))->assertSessionHasErrors('moneda');
    }
}
