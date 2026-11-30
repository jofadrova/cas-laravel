<?php

namespace App\Services;

use App\Models\{ContaComprobante, ContaCuenta, ContaPeriodo, Pago, Prestamo};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IntegracionContableService
{
    public const OPERACIONES = [
        'PRESTAMO' => 'Desembolso de préstamos', 'COBRO' => 'Cobros de préstamos',
        'COBRO_MENSUAL' => 'Cobros mensuales MinDef y garantes',
        'AMORTIZACION' => 'Amortizaciones de capital', 'CERTIFICADOS' => 'Certificados de aportación', 'FVS' => 'FVS',
    ];

    public function conceptos(string $tipo): array
    {
        return match ($tipo) {
            'PRESTAMO' => ['capital' => 'Cartera / capital (Debe)', 'disponible' => 'Banco o caja de desembolso (Haber)'],
            'COBRO', 'COBRO_MENSUAL' => ['disponible' => 'Banco, caja o cuenta por cobrar MinDef (Debe)', 'capital' => 'Capital recuperado (Haber)',
                'interes' => 'Intereses (Haber)', 'min_defensa' => 'MinDef (Haber)', 'itf' => 'ITF (Haber)',
                'papel' => 'Reposición de formulario (Haber)', 'otros_cuota' => 'Otros componentes de cuota (Haber)', 'excedente' => 'Excedente recibido (Haber)'],
            'AMORTIZACION' => ['disponible' => 'Banco o caja (Debe)', 'capital' => 'Capital amortizado (Haber)'],
            'CERTIFICADOS' => ['disponible' => 'Contrapartida del aporte consolidado (Debe)', 'ao' => 'Aportes AO (Haber)', 'av' => 'Aportes AV (Haber)', 'ai' => 'Aportes AI (Haber)'],
            'FVS' => ['disponible' => 'Contrapartida del FVS consolidado (Debe)', 'fvs' => 'FVS identificado (Haber)', 'fvs_observado' => 'FVS por identificar (Haber)'],
            default => throw ValidationException::withMessages(['operacion' => 'Operación no válida.']),
        };
    }

    public function fuente(string $tipo): array
    {
        return match ($tipo) {
            'PRESTAMO' => ['solicitudes', 'id_solicitud', 'fecha_deposito', 'monto'],
            'COBRO', 'COBRO_MENSUAL', 'AMORTIZACION' => ['pagos', 'id', 'fecha', 'monto'],
            'CERTIFICADOS' => ['lote_certificado_aporte_procesamientos', 'id', 'fecha_consolidacion', 'total_descuento'],
            'FVS' => ['lote_fvs_procesamientos', 'id', 'fecha_finalizacion', 'monto_total'],
            default => throw ValidationException::withMessages(['operacion' => 'Operación no válida.']),
        };
    }

    private function centavos($importe): int { return (int) round((float) $importe * 100); }
    private function error(string $mensaje): never { throw ValidationException::withMessages(['integracion' => $mensaje]); }

    public function datos(string $tipo, int $id): array
    {
        [$tabla, $pk, $fechaCampo] = $this->fuente($tipo);
        $origen = DB::table($tabla)->where($pk, $id)->first();
        if (!$origen) $this->error('La operación de origen ya no existe.');
        $fecha = substr((string) $origen->{$fechaCampo}, 0, 10);
        $moneda = 'B'; $cambio = 1; $componentes = []; $debito = 'disponible';
        if ($tipo === 'PRESTAMO') {
            $p = Prestamo::with('tipo')->findOrFail($id);
            if (!in_array($p->estado, ['AC', 'DI', 'PA', 'CE']) || $p->editable) $this->error('El préstamo no está confirmado.');
            if ($p->id_solicitud_origen || $p->refinanciado) $this->error('Este préstamo es un refinanciamiento: requiere un asiento manual que separe saldo transferido y desembolso efectivo.');
            if (!in_array($p->tipo?->tipo_moneda, ['BS', 'SB', 'B', 'SU'])) $this->error('Moneda del préstamo no reconocida.');
            $moneda = $p->tipo->tipo_moneda === 'SU' ? 'U' : 'B';
            $cambio = $moneda === 'U' ? (float) $p->tipo_cambio : 1;
            $total = $this->centavos($p->monto);
            $componentes = ['capital' => $total, 'disponible' => $total]; $debito = 'capital';
        } elseif (in_array($tipo, ['COBRO', 'COBRO_MENSUAL', 'AMORTIZACION'])) {
            $p = Pago::with(['pagosCuotas.cuotaSolicitud.solicitud.tipo', 'amortizacionCapital.prestamo.tipo'])->findOrFail($id);
            if ($p->estado !== 'AC' || ($tipo === 'AMORTIZACION') !== ($p->tipo_pago === 'AM')) $this->error('El pago no está activo o no corresponde a esta operación.');
            $mensual = DB::table('lote_prestamo_pagos')->where('pago_id', $id)->exists();
            if (($tipo === 'COBRO_MENSUAL') !== $mensual) $this->error('Seleccione la operación correspondiente: cobro individual o cobro mensual.');
            if (!in_array($p->tipo_pago, ['PC', 'PT', 'AM'])) $this->error('Tipo de pago no soportado para generación automática.');
            $fecha = ($p->fecha_deposito ?? $p->fecha)?->toDateString();
            $moneda = $p->tipo_moneda;
            $cambio = $moneda === 'U' ? (float) $p->tipo_cambio : 1;
            $total = $this->centavos($p->monto);
            $componentes = ['disponible' => $total];
            if ($tipo === 'AMORTIZACION') {
                $a = $p->amortizacionCapital;
                if (!$a || $a->estado !== 'AC') $this->error('Falta el respaldo activo de amortización.');
                $factor = $this->factor($a->prestamo?->tipo?->tipo_moneda, $moneda, $p->tipo_cambio);
                $componentes['capital'] = $this->centavos((float) $a->monto_capital * $factor);
            } else {
                if ($p->pagosCuotas->isEmpty()) $this->error('El pago no tiene cuotas de respaldo.');
                foreach ($p->pagosCuotas as $pc) {
                    $cuota = $pc->cuotaSolicitud;
                    if (!$cuota || $pc->estado !== 'AC') $this->error('Una cuota de respaldo está ausente o anulada.');
                    $factor = $this->factor($cuota->solicitud?->tipo?->tipo_moneda, $moneda, $p->tipo_cambio);
                    $campos = $p->tipo_pago === 'PT' ? ['capital' => 'amortizacion_cap'] : ['capital' => 'amortizacion_cap', 'interes' => 'interes', 'min_defensa' => 'min_defensa', 'itf' => 'itf', 'papel' => 'papel'];
                    $base = 0;
                    foreach ($campos as $concepto => $campo) {
                        $base += $this->centavos($cuota->{$campo});
                        $componentes[$concepto] = ($componentes[$concepto] ?? 0) + $this->centavos((float) $cuota->{$campo} * $factor);
                    }
                    if ($p->tipo_pago === 'PC') {
                        $resto = $this->centavos($cuota->cuota_fija) - $base;
                        if ($resto < 0) $this->error('Los componentes de la cuota superan su importe. Revise el origen.');
                        $componentes['otros_cuota'] = ($componentes['otros_cuota'] ?? 0) + (int) round($resto * $factor);
                    }
                    $esperado = $p->tipo_pago === 'PT' ? $cuota->amortizacion_cap : $cuota->cuota_fija;
                    if ($this->centavos($pc->monto) !== $this->centavos($esperado)) $this->error('El pago de cuota es parcial o no coincide con su desglose. Requiere revisión manual.');
                }
                $componentes['excedente'] = $this->centavos($p->diferencia);
            }
        } else {
            $lote = DB::table('lotes_mensuales')->where('id', $origen->lote_mensual_id)->first();
            if (!$lote || $lote->estado === 'ANULADO') $this->error('El lote no existe o está anulado.');
            if ($tipo === 'CERTIFICADOS') {
                $total = $this->centavos($origen->total_descuento);
                $componentes = ['disponible' => $total, 'ao' => $this->centavos($origen->monto_ao), 'av' => $this->centavos($origen->monto_av), 'ai' => $this->centavos($origen->monto_ai)];
            } else {
                $total = $this->centavos($origen->monto_total);
                $validos = \App\Models\LoteFvsRegistro::where('lote_mensual_id', $origen->lote_mensual_id)->where('estado', \App\Models\LoteFvsRegistro::ESTADO_VALIDO)->sum('monto_descuento');
                $componentes = ['disponible' => $total, 'fvs' => $this->centavos($validos), 'fvs_observado' => $total - $this->centavos($validos)];
            }
        }
        if (!$fecha || !in_array($moneda, ['B', 'U']) || $total <= 0) $this->error('Revise fecha, moneda e importe del origen.');
        if (min($componentes) < 0 || array_sum($componentes) !== $total * 2) $this->error('El desglose no cuadra con el importe de origen (incluidos redondeos). No se generó el asiento.');
        return compact('tipo', 'id', 'fecha', 'moneda', 'cambio', 'componentes', 'debito');
    }

    private function factor(?string $monedaPrestamo, string $monedaPago, $cambio): float
    {
        if (!in_array($monedaPrestamo, ['BS', 'SB', 'B', 'SU'])) $this->error('Falta una moneda válida en el préstamo.');
        $original = $monedaPrestamo === 'SU' ? 'U' : 'B';
        if ($original === $monedaPago) return 1;
        if ($original === 'U' && $monedaPago === 'B' && (float) $cambio > 0) return (float) $cambio;
        $this->error('Falta el tipo de cambio del cobro para desglosar los importes.');
    }

    public function generar(string $tipo, int $id, int $usuario, ?float $cotizacion = null): ContaComprobante
    {
        $this->fuente($tipo);
        return DB::transaction(function () use ($tipo, $id, $usuario, $cotizacion) {
            DB::table('conta_integracion_operaciones')->insertOrIgnore(['operacion' => $tipo, 'origen_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            $op = DB::table('conta_integracion_operaciones')->where('operacion', $tipo)->where('origen_id', $id)->lockForUpdate()->first();
            $anterior = $op->comprobante_id ? ContaComprobante::findOrFail($op->comprobante_id) : null;
            if ($anterior && $anterior->estado === 'CONTABILIZADO') return $anterior;
            $datos = $this->datos($tipo, $id);
            $cambio = $datos['moneda'] === 'B' ? 1 : ($datos['cambio'] > 0 ? $datos['cambio'] : $cotizacion);
            if (!$cambio || $cambio <= 0) $this->error('Indique la cotización documentada del dólar; el origen no tiene una cotización registrada.');
            $periodo = ContaPeriodo::paraFecha($datos['fecha'])->lockForUpdate()->first();
            if (!$periodo) $this->error('La fecha de origen requiere un período contable habilitado.');
            $lineas = [];
            $mapa = DB::table('conta_integracion_cuentas')->where('operacion', $tipo)->where('moneda', $datos['moneda'])->pluck('cuenta_id', 'concepto');
            $cuentas = ContaCuenta::whereIn('id', $mapa->values())->get()->keyBy('id');
            foreach ($datos['componentes'] as $concepto => $centavos) {
                if (!$centavos) continue;
                $cuenta = $cuentas->get($mapa->get($concepto));
                if (!$cuenta || !$cuenta->estado || !$cuenta->acepta_movimientos || !in_array($cuenta->moneda, [$datos['moneda'], 'M'])
                    || ($cuenta->vigente_desde && $cuenta->vigente_desde->toDateString() > $datos['fecha'])
                    || ($cuenta->vigente_hasta && $cuenta->vigente_hasta->toDateString() < $datos['fecha'])) $this->error('Configure una cuenta activa, vigente y compatible para: '.$concepto.'.');
                $lineas[] = ['cuenta_id' => $cuenta->id, 'glosa' => $this->conceptos($tipo)[$concepto], 'debe' => $concepto === $datos['debito'] ? $centavos / 100 : 0, 'haber' => $concepto !== $datos['debito'] ? $centavos / 100 : 0];
            }
            $debeBs = $haberBs = 0;
            foreach ($lineas as $linea) { $debeBs += $this->centavos($linea['debe'] * $cambio); $haberBs += $this->centavos($linea['haber'] * $cambio); }
            if ($debeBs !== $haberBs) $this->error('La conversión a Bs no cuadra por redondeo. Requiere revisión contable.');
            $c = $anterior?->estado === 'BORRADOR' ? $anterior : new ContaComprobante;
            $c->fill(['periodo_id' => $periodo->id, 'fecha' => $datos['fecha'], 'tipo' => $tipo === 'PRESTAMO' ? 'EGRESO' : 'INGRESO',
                'estado' => 'BORRADOR', 'glosa' => self::OPERACIONES[$tipo].' · Origen #'.$id, 'respaldo' => $tipo.' #'.$id,
                'moneda' => $datos['moneda'], 'tipo_cambio' => $cambio, 'creado_por' => $c->creado_por ?? $usuario, 'integracion_id' => $op->id, 'origen_datos' => $datos])->save();
            $c->detalles()->delete();
            $c->detalles()->createMany($lineas);
            DB::table('conta_integracion_operaciones')->where('id', $op->id)->update(['comprobante_id' => $c->id, 'updated_at' => now()]);
            DB::table('conta_comprobante_eventos')->insert(['comprobante_id' => $c->id, 'usuario_id' => $usuario, 'accion' => 'GENERADO', 'motivo' => 'Origen '.$tipo.' #'.$id.($anterior ? ' · Versión previa #'.$anterior->id : ''), 'created_at' => now()]);
            return $c;
        }, 3);
    }

    public function validarOrigen(ContaComprobante $c): void
    {
        if (!$c->integracion_id) return;
        $op = DB::table('conta_integracion_operaciones')->where('id', $c->integracion_id)->lockForUpdate()->first();
        if (!$op || $op->comprobante_id != $c->id || $this->datos($op->operacion, $op->origen_id) != $c->origen_datos) {
            $this->error('El origen cambió después de generar el borrador. Revise y regenere desde la bandeja.');
        }
    }

    public function sincronizar(ContaComprobante $c, string $estado): void
    {
        if (!$c->integracion_id) return;
        $op = DB::table('conta_integracion_operaciones')->find($c->integracion_id);
        if (in_array($op->operacion, ['CERTIFICADOS', 'FVS'])) {
            [$tabla] = $this->fuente($op->operacion);
            DB::table($tabla)->where('id', $op->origen_id)->update(['estado_contable' => $estado, 'asiento_contable_id' => $c->id, 'updated_at' => now()]);
        } elseif ($op->operacion === 'COBRO_MENSUAL') {
            $pagoLote = DB::table('lote_prestamo_pagos')->where('pago_id', $op->origen_id)->first();
            if (!$pagoLote) return;
            $loteId = $pagoLote->lote_prestamo_procesamiento_id;
            DB::table('lote_prestamo_procesamientos')->where('id', $loteId)->lockForUpdate()->first();
            $pendientes = DB::table('lote_prestamo_pagos as p')
                ->leftJoin('conta_integracion_operaciones as o', fn ($j) => $j->on('o.origen_id', '=', 'p.pago_id')->where('o.operacion', 'COBRO_MENSUAL'))
                ->leftJoin('conta_comprobantes as c', 'c.id', '=', 'o.comprobante_id')
                ->where('p.lote_prestamo_procesamiento_id', $loteId)
                ->where(fn ($q) => $q->whereNull('c.estado')->orWhere('c.estado', '<>', 'CONTABILIZADO'))->exists();
            // Hay un comprobante por pago; el vínculo múltiple queda en conta_integracion_operaciones.
            DB::table('lote_prestamo_procesamientos')->where('id', $loteId)->update(['estado_contable' => $pendientes ? 'PENDIENTE' : 'CONTABILIZADO', 'updated_at' => now()]);
        }
    }
}
