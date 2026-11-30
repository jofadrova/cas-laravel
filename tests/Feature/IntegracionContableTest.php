<?php

namespace Tests\Feature;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, User};
use App\Services\{ContabilizacionService, IntegracionContableService};
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class IntegracionContableTest extends TestCase
{
    private User $usuario;
    private IntegracionContableService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function ($t) { $t->id(); $t->string('name'); $t->timestamps(); });
        foreach (['2026_06_15_184042_create_permission_tables.php', '2026_08_03_120000_create_conta_cuentas_table.php', '2026_11_29_120000_create_conta_gestiones_table.php', '2026_11_29_130000_create_conta_comprobantes_table.php', '2026_11_29_140000_add_contabilizacion_comprobantes.php', '2026_11_29_150000_create_conta_integracion_tables.php', '2026_11_29_160000_add_socio_to_conta_detalles.php', '2026_11_29_170000_create_conta_cierres.php'] as $archivo) (require database_path('migrations/'.$archivo))->up();
        $this->seed(\Database\Seeders\ContabilidadPermissionSeeder::class);
        $this->usuario = User::create(['name' => 'Contador']);
        $g = ContaGestion::create(['nombre' => '2026', 'inicio' => '2026-01-01', 'fin' => '2026-12-31', 'creado_por' => $this->usuario->id]);
        $g->periodos()->create(['inicio' => '2026-01-01', 'fin' => '2026-01-31', 'habilitado' => true]);
        Schema::create('tasa', function ($t) { $t->id('id_tasa'); $t->string('tipo_moneda'); });
        Schema::create('solicitudes', function ($t) { $t->id('id_solicitud'); $t->integer('tipo_prestamo'); $t->decimal('monto'); $t->date('fecha_deposito'); $t->decimal('tipo_cambio', 12, 5)->nullable(); $t->string('estado'); $t->boolean('editable')->default(false); $t->boolean('refinanciado')->default(false); $t->integer('id_solicitud_origen')->nullable(); });
        Schema::create('pagos', function ($t) { $t->id(); $t->decimal('monto'); $t->decimal('diferencia')->default(0); $t->string('tipo_moneda'); $t->decimal('tipo_cambio', 12, 5)->nullable(); $t->date('fecha'); $t->date('fecha_deposito')->nullable(); $t->string('tipo_pago'); $t->string('estado'); });
        Schema::create('cuotas_solicitud', function ($t) { $t->id(); $t->integer('id_solicitud'); foreach (['cuota_fija','amortizacion_cap','interes','min_defensa','itf','papel'] as $c) $t->decimal($c)->default(0); });
        Schema::create('pagos_cuotas', function ($t) { $t->id(); $t->integer('id_pago'); $t->integer('id_cuota_solicitud'); $t->decimal('monto'); $t->string('estado'); });
        Schema::create('amortizaciones_capital', function ($t) { $t->id(); $t->integer('id_pago'); $t->integer('id_solicitud'); $t->decimal('monto_capital'); $t->string('estado'); });
        Schema::create('lotes_mensuales', function ($t) { $t->id(); $t->string('estado'); });
        Schema::create('lote_prestamo_pagos', function ($t) { $t->id(); $t->integer('pago_id'); $t->integer('lote_prestamo_procesamiento_id'); });
        Schema::create('lote_prestamo_procesamientos', function ($t) { $t->id(); $t->string('estado_contable'); $t->timestamps(); });
        Schema::create('lote_certificado_aporte_procesamientos', function ($t) { $t->id(); $t->integer('lote_mensual_id'); $t->dateTime('fecha_consolidacion'); foreach (['total_descuento','monto_ao','monto_av','monto_ai'] as $c) $t->decimal($c); $t->string('estado_contable'); $t->integer('asiento_contable_id')->nullable(); $t->timestamps(); });
        Schema::create('lote_fvs_procesamientos', function ($t) { $t->id(); $t->integer('lote_mensual_id'); $t->dateTime('fecha_finalizacion'); $t->decimal('monto_total'); $t->string('estado_contable'); $t->integer('asiento_contable_id')->nullable(); $t->timestamps(); });
        Schema::create('lote_ufv_registros', function ($t) { $t->id(); $t->integer('lote_mensual_id'); $t->decimal('monto_descuento'); $t->string('estado'); });
        DB::table('tasa')->insert(['id_tasa' => 1, 'tipo_moneda' => 'BS']);
        DB::table('solicitudes')->insert(['id_solicitud' => 1, 'tipo_prestamo' => 1, 'monto' => 1000, 'fecha_deposito' => '2026-01-10', 'estado' => 'AC']);
        DB::table('lotes_mensuales')->insert(['id' => 1, 'estado' => 'PROCESADO']);
        $this->servicio = app(IntegracionContableService::class);
    }

    private function configurar(string $tipo, string $moneda = 'B'): void
    {
        foreach ($this->servicio->conceptos($tipo) as $concepto => $nombre) {
            $cuenta = ContaCuenta::create(['codigo' => $tipo.'-'.$moneda.'-'.$concepto, 'nombre' => $nombre, 'tipo' => 'ACTIVO', 'naturaleza' => 'D', 'moneda' => $moneda, 'nivel' => 1, 'acepta_movimientos' => true, 'estado' => true]);
            DB::table('conta_integracion_cuentas')->insert(['operacion' => $tipo, 'moneda' => $moneda, 'concepto' => $concepto, 'cuenta_id' => $cuenta->id, 'actualizado_por' => $this->usuario->id]);
        }
    }

    private function pago(string $tipo = 'PC', float $monto = 120): int
    {
        $id = DB::table('pagos')->insertGetId(['monto' => $monto, 'tipo_moneda' => 'B', 'fecha' => '2026-01-10', 'fecha_deposito' => '2026-01-09', 'tipo_pago' => $tipo, 'estado' => 'AC']);
        if ($tipo === 'AM') DB::table('amortizaciones_capital')->insert(['id_pago' => $id, 'id_solicitud' => 1, 'monto_capital' => $monto, 'estado' => 'AC']);
        else {
            $cuota = DB::table('cuotas_solicitud')->insertGetId(['id_solicitud' => 1, 'cuota_fija' => 120, 'amortizacion_cap' => 100, 'interes' => 15, 'min_defensa' => 2, 'itf' => 1, 'papel' => 1]);
            DB::table('pagos_cuotas')->insert(['id_pago' => $id, 'id_cuota_solicitud' => $cuota, 'monto' => $tipo === 'PT' ? 100 : 120, 'estado' => 'AC']);
        }
        return $id;
    }

    public function test_prestamo_generacion_idempotente_origen_modificado_y_reversion(): void
    {
        $this->configurar('PRESTAMO');
        $c = $this->servicio->generar('PRESTAMO', 1, $this->usuario->id);
        $this->assertSame('EGRESO', $c->tipo);
        $this->assertEquals(1000, $c->detalles->sum('debe'));
        $this->assertEquals($c->id, $this->servicio->generar('PRESTAMO', 1, $this->usuario->id)->id);
        $this->assertDatabaseCount('conta_comprobantes', 1);
        DB::table('solicitudes')->where('id_solicitud', 1)->update(['monto' => 900]);
        try { app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id); $this->fail('Origen modificado'); } catch (ValidationException $e) { $this->assertArrayHasKey('integracion', $e->errors()); }
        $this->servicio->generar('PRESTAMO', 1, $this->usuario->id);
        app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        $this->assertEquals($c->id, $this->servicio->generar('PRESTAMO', 1, $this->usuario->id)->id);
        app(ContabilizacionService::class)->revertir($c->id, '2026-01-11', 'Corrección', $this->usuario->id);
        $nuevo = $this->servicio->generar('PRESTAMO', 1, $this->usuario->id);
        $this->assertNotEquals($c->id, $nuevo->id);
        $this->assertSame($c->integracion_id, $nuevo->integracion_id);
    }

    public function test_cobro_total_amortizacion_y_mensual_sin_duplicar(): void
    {
        foreach (['COBRO', 'AMORTIZACION', 'COBRO_MENSUAL'] as $tipo) $this->configurar($tipo);
        $id = $this->pago();
        $c = $this->servicio->generar('COBRO', $id, $this->usuario->id);
        $this->assertSame('2026-01-09', $c->fecha->toDateString());
        $this->assertEquals(120, $c->detalles->sum('haber'));
        $this->assertEquals(1, $c->origen_datos['componentes']['otros_cuota'] / 100);
        $total = $this->servicio->generar('COBRO', $this->pago('PT', 100), $this->usuario->id);
        $this->assertCount(2, $total->detalles);
        $am = $this->servicio->generar('AMORTIZACION', $this->pago('AM', 50), $this->usuario->id);
        $this->assertEquals(50, $am->detalles->sum('haber'));
        $mensual = $this->pago();
        DB::table('lote_prestamo_procesamientos')->insert(['id' => 1, 'estado_contable' => 'PENDIENTE']);
        DB::table('lote_prestamo_pagos')->insert(['pago_id' => $mensual, 'lote_prestamo_procesamiento_id' => 1]);
        try { $this->servicio->generar('COBRO', $mensual, $this->usuario->id); $this->fail('No permite otro origen para el mismo pago'); } catch (ValidationException $e) { $this->assertArrayHasKey('integracion', $e->errors()); }
        $c = $this->servicio->generar('COBRO_MENSUAL', $mensual, $this->usuario->id);
        app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        $this->assertDatabaseHas('lote_prestamo_procesamientos', ['id' => 1, 'estado_contable' => 'CONTABILIZADO']);
        app(ContabilizacionService::class)->revertir($c->id, '2026-01-11', 'Corrección', $this->usuario->id);
        $this->assertDatabaseHas('lote_prestamo_procesamientos', ['id' => 1, 'estado_contable' => 'PENDIENTE']);
    }

    public function test_certificados_fvs_cuentas_y_estados(): void
    {
        DB::table('lote_certificado_aporte_procesamientos')->insert(['id' => 1, 'lote_mensual_id' => 1, 'fecha_consolidacion' => '2026-01-10', 'total_descuento' => 120, 'monto_ao' => 100, 'monto_av' => 10, 'monto_ai' => 10, 'estado_contable' => 'PENDIENTE']);
        try { $this->servicio->generar('CERTIFICADOS', 1, $this->usuario->id); $this->fail('Sin cuentas'); } catch (ValidationException $e) { $this->assertDatabaseCount('conta_comprobantes', 0); }
        $this->configurar('CERTIFICADOS');
        $c = $this->servicio->generar('CERTIFICADOS', 1, $this->usuario->id);
        $this->assertCount(4, $c->detalles);
        app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        $this->assertDatabaseHas('lote_certificado_aporte_procesamientos', ['id' => 1, 'estado_contable' => 'CONTABILIZADO', 'asiento_contable_id' => $c->id]);
        app(ContabilizacionService::class)->revertir($c->id, '2026-01-11', 'Corrección', $this->usuario->id);
        $this->assertDatabaseHas('lote_certificado_aporte_procesamientos', ['id' => 1, 'estado_contable' => 'REVERTIDO']);
        $this->configurar('FVS');
        DB::table('lote_fvs_procesamientos')->insert(['id' => 1, 'lote_mensual_id' => 1, 'fecha_finalizacion' => '2026-01-10', 'monto_total' => 30, 'estado_contable' => 'PENDIENTE']);
        DB::table('lote_ufv_registros')->insert([['lote_mensual_id' => 1, 'monto_descuento' => 20, 'estado' => 'VALIDO'], ['lote_mensual_id' => 1, 'monto_descuento' => 10, 'estado' => 'NO_ENCONTRADO']]);
        $fvs = $this->servicio->generar('FVS', 1, $this->usuario->id);
        $this->assertEquals(1000, $fvs->origen_datos['componentes']['fvs_observado']);
        app(ContabilizacionService::class)->contabilizar($fvs->id, $this->usuario->id);
        $this->assertDatabaseHas('lote_fvs_procesamientos', ['estado_contable' => 'CONTABILIZADO', 'asiento_contable_id' => $fvs->id]);
    }

    public function test_moneda_periodo_desbalance_y_permisos(): void
    {
        $this->actingAs($this->usuario)->get(route('contabilidad.integracion.index'))->assertForbidden();
        $this->post(route('contabilidad.integracion.generar'), ['operacion' => 'PRESTAMO', 'origen_id' => 1])->assertForbidden();
        $this->usuario->givePermissionTo(['contabilidad.integracion.ver', 'contabilidad.integracion.configurar', 'contabilidad.integracion.generar', 'contabilidad.comprobantes.ver', 'contabilidad.comprobantes.editar']);
        $this->get(route('contabilidad.integracion.index', ['desde' => '2026-01-01', 'hasta' => '2026-01-31']))->assertOk()->assertSee('Generar borrador');
        $this->get(route('contabilidad.integracion.configuracion'))->assertOk();
        $this->configurar('PRESTAMO', 'U');
        DB::table('tasa')->where('id_tasa', 1)->update(['tipo_moneda' => 'SU']);
        try { $this->servicio->generar('PRESTAMO', 1, $this->usuario->id); $this->fail('Sin cambio'); } catch (ValidationException $e) { $this->assertDatabaseCount('conta_comprobantes', 0); }
        $c = $this->servicio->generar('PRESTAMO', 1, $this->usuario->id, 6.96);
        $this->get(route('contabilidad.comprobantes.edit', $c))->assertForbidden();
        $this->get(route('contabilidad.comprobantes.show', $c))->assertOk()->assertSee('Integrado desde');
        app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        $this->assertEquals(6960, $c->detalles()->sum('debe_bs'));
        $this->configurar('COBRO');
        DB::table('tasa')->where('id_tasa', 1)->update(['tipo_moneda' => 'BS']);
        try { $this->servicio->generar('COBRO', $this->pago('PC', 119), $this->usuario->id); $this->fail('Desbalance'); } catch (ValidationException $e) { $this->assertStringContainsString('no cuadra', $e->getMessage()); }
        DB::table('conta_periodos')->update(['habilitado' => false]);
        try { $this->servicio->generar('COBRO', $this->pago(), $this->usuario->id); $this->fail('Período bloqueado'); } catch (ValidationException $e) { $this->assertStringContainsString('período', $e->getMessage()); }
    }

    public function test_nuevo_prestamo_vincula_egreso_existente_y_no_lo_duplica(): void
    {
        $this->actingAs($this->usuario);
        Schema::table('tasa', function ($t) {
            foreach (['monto_max', 'plazo_max', 'porcentaje', 'min_defensa', 'itf'] as $campo) $t->decimal($campo)->default(0);
        });
        Schema::table('solicitudes', function ($t) {
            foreach (['nro_solicitud', 'ide_per', 'id_garante1', 'id_garante2', 'saldo_actual', 'periodo', 'ultima_cuota', 'interes', 'min_defensa', 'itf', 'monto_mora', 'gadm', 'periodo_gadm'] as $campo) $t->decimal($campo)->default(0);
            $t->string('asiento')->nullable(); $t->string('motivo')->nullable();
        });
        DB::table('tasa')->update(['monto_max' => 10000, 'plazo_max' => 120]);
        $this->configurar('PRESTAMO');
        $cuentas = ContaCuenta::pluck('id')->all();
        $periodo = DB::table('conta_periodos')->value('id');
        $c = ContaComprobante::create(['periodo_id' => $periodo, 'fecha' => '2026-01-10', 'tipo' => 'EGRESO', 'estado' => 'BORRADOR', 'glosa' => 'Desembolso autorizado', 'respaldo' => 'Orden 1', 'moneda' => 'B', 'tipo_cambio' => 1, 'creado_por' => $this->usuario->id]);
        $c->detalles()->createMany([['cuenta_id' => $cuentas[0], 'debe' => 1000, 'haber' => 0], ['cuenta_id' => $cuentas[1], 'debe' => 0, 'haber' => 1000]]);
        $datos = ['tipo_prestamo' => 1, 'id_socio' => 1, 'monto' => 1000, 'plazo' => 12, 'fechaPrestamo' => '2026-01-10', 'tipo_cambio' => 1, 'asiento' => $c->id, 'motivo' => 'Prueba', 'cronograma' => '[]'];
        $servicio = app(\App\Services\PrestamoService::class);
        try { $servicio->consolidar($datos); $this->fail('No admite borrador'); } catch (ValidationException $e) { $this->assertArrayHasKey('asiento', $e->errors()); }
        app(ContabilizacionService::class)->contabilizar($c->id, $this->usuario->id);
        $reglas = (new \App\Http\Requests\StorePrestamoRequest)->rules()['asiento'];
        $this->assertTrue(\Illuminate\Support\Facades\Validator::make(['asiento' => $c->id], ['asiento' => $reglas])->passes());
        try { $servicio->consolidar(array_replace($datos, ['monto' => 900])); $this->fail('No admite otro importe'); } catch (ValidationException $e) { $this->assertArrayHasKey('asiento', $e->errors()); }
        $prestamo = $servicio->consolidar($datos);
        $this->assertEquals($c->fresh()->numero, $prestamo->numero_asiento);
        $this->assertDatabaseHas('conta_integracion_operaciones', ['operacion' => 'PRESTAMO', 'origen_id' => $prestamo->getKey(), 'comprobante_id' => $c->id]);
        $this->assertEquals($c->id, $this->servicio->generar('PRESTAMO', $prestamo->getKey(), $this->usuario->id)->id);
        $this->assertDatabaseCount('conta_comprobantes', 1);
        $this->assertDatabaseHas('conta_comprobante_eventos', ['comprobante_id' => $c->id, 'accion' => 'VINCULADO']);
        $this->assertFalse(\Illuminate\Support\Facades\Validator::make(['asiento' => $c->id], ['asiento' => $reglas])->passes());
        try { $servicio->consolidar($datos); $this->fail('No permite reutilizar egreso'); } catch (ValidationException $e) { $this->assertArrayHasKey('asiento', $e->errors()); }
        try { $servicio->actualizar($prestamo, $datos); $this->fail('No edita préstamo vinculado'); } catch (ValidationException $e) { $this->assertArrayHasKey('asiento', $e->errors()); }
    }

    public function test_formulario_prestamo_valida_en_backend_y_agrupa_mensajes(): void
    {
        $this->actingAs($this->usuario)->postJson(route('prestamos.store'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['id_socio', 'tipo_prestamo', 'monto', 'plazo', 'asiento', 'fechaPrestamo', 'motivo', 'cronograma', 'tipo_cambio']);
        $vista = $this->withViewErrors(['monto' => 'Debe ingresar el monto del préstamo.'])
            ->view('prestamos.create', ['tipos' => collect(), 'egresos' => collect()]);
        $vista->assertSee('novalidate', false)->assertSee('Revise estos datos')->assertSee('Información para el registro')->assertSee('Egreso pendiente');
        $html = (string) $vista;
        $this->assertDoesNotMatchRegularExpression('/<(?:input|select|textarea)\b[^>]*\s(?:required|min|max|step|maxlength|pattern)(?:\s|=|>)/i', $html);
        $this->assertStringNotContainsString('invalid-feedback', $html);
        $reglas = (new \App\Http\Requests\StorePrestamoRequest)->rules();
        $v = \Illuminate\Support\Facades\Validator::make(['motivo' => str_repeat('a', 201), 'id_socio' => 7, 'id_garante1' => 7], ['motivo' => $reglas['motivo'], 'id_garante1' => ['different:id_socio']]);
        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('motivo', $v->errors()->toArray());
        $this->assertArrayHasKey('id_garante1', $v->errors()->toArray());
    }
}
