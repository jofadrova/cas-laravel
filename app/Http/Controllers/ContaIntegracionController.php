<?php

namespace App\Http\Controllers;

use App\Models\ContaCuenta;
use App\Services\IntegracionContableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContaIntegracionController extends Controller
{
    public function index(Request $request, IntegracionContableService $servicio)
    {
        $filtros = $request->validate([
            'operacion' => ['nullable', Rule::in(array_keys(IntegracionContableService::OPERACIONES))],
            'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'origen_id' => ['nullable', 'integer', 'min:1'], 'estado' => ['nullable', Rule::in(['PENDIENTE', 'BORRADOR', 'CONTABILIZADO', 'REVERTIDO', 'TODOS'])],
        ]);
        $tipo = $filtros['operacion'] ?? 'PRESTAMO';
        $desde = $filtros['desde'] ?? now()->startOfMonth()->toDateString();
        $hasta = $filtros['hasta'] ?? now()->toDateString();
        $estado = $filtros['estado'] ?? 'PENDIENTE';
        [$tabla, $pk, $fecha, $monto] = $servicio->fuente($tipo);
        // Comparar fechas sin horas también incluye columnas DATE del legacy.
        $q = DB::table($tabla.' as s')
            ->leftJoin('conta_integracion_operaciones as o', fn ($j) => $j->on('o.origen_id', '=', 's.'.$pk)->where('o.operacion', $tipo))
            ->leftJoin('conta_comprobantes as c', 'c.id', '=', 'o.comprobante_id')
            ->where('s.'.$fecha, '>=', $desde)->where('s.'.$fecha, '<', \Carbon\Carbon::parse($hasta)->addDay()->toDateString());
        if ($tipo === 'PRESTAMO') $q->whereIn('s.estado', ['AC', 'DI', 'PA', 'CE']);
        if (in_array($tipo, ['COBRO', 'COBRO_MENSUAL', 'AMORTIZACION'])) {
            $q->where('s.estado', 'AC');
            $tipo === 'AMORTIZACION' ? $q->where('s.tipo_pago', 'AM') : $q->whereIn('s.tipo_pago', ['PC', 'PT']);
            $q->whereExists(fn ($q) => $q->selectRaw('1')->from('lote_prestamo_pagos as lp')->whereColumn('lp.pago_id', 's.id'), 'and', $tipo !== 'COBRO_MENSUAL');
        }
        if (!empty($filtros['origen_id'])) $q->where('s.'.$pk, $filtros['origen_id']);
        if ($estado === 'PENDIENTE') $q->whereNull('c.id');
        elseif ($estado !== 'TODOS') $q->where('c.estado', $estado);
        $moneda = in_array($tipo, ['COBRO', 'COBRO_MENSUAL', 'AMORTIZACION']) ? 's.tipo_moneda' : "'B'";
        if ($tipo === 'PRESTAMO') {
            $q->leftJoin('tasa as t', 't.id_tasa', '=', 's.tipo_prestamo');
            $moneda = "CASE WHEN t.tipo_moneda = 'SU' THEN 'U' ELSE 'B' END";
        }
        $registros = $q->select(['s.'.$pk.' as origen_id', 's.'.$fecha.' as fecha', 's.'.$monto.' as monto', 'c.id as comprobante_id', 'c.numero', 'c.estado'])
            ->selectRaw($moneda.' as moneda')->orderByDesc('s.'.$pk)->paginate(20)->withQueryString();
        return view('contabilidad.integracion.index', compact('registros', 'tipo', 'desde', 'hasta', 'estado'));
    }

    public function configuracion(Request $request, IntegracionContableService $servicio)
    {
        $filtros = $request->validate([
            'operacion' => ['nullable', Rule::in(array_keys(IntegracionContableService::OPERACIONES))],
            'moneda' => ['nullable', Rule::in(['B', 'U'])],
        ]);
        $tipo = $filtros['operacion'] ?? 'PRESTAMO';
        $conceptos = $servicio->conceptos($tipo);
        $moneda = $filtros['moneda'] ?? 'B';
        $cuentas = ContaCuenta::where('estado', true)->where('acepta_movimientos', true)->whereIn('moneda', [$moneda, 'M'])->orderBy('codigo')->get();
        $configuracion = DB::table('conta_integracion_cuentas')->where('operacion', $tipo)->where('moneda', $moneda)->pluck('cuenta_id', 'concepto');
        return view('contabilidad.integracion.configuracion', compact('tipo', 'moneda', 'conceptos', 'cuentas', 'configuracion'));
    }

    public function guardarConfiguracion(Request $request, IntegracionContableService $servicio)
    {
        $datos = $request->validate(['operacion' => ['required', Rule::in(array_keys(IntegracionContableService::OPERACIONES))], 'moneda' => ['required', Rule::in(['B', 'U'])],
            'cuentas' => ['required', 'array'], 'cuentas.*' => ['nullable', 'integer', Rule::exists('conta_cuentas', 'id')->where(fn ($q) => $q->where('estado', true)->where('acepta_movimientos', true)->whereIn('moneda', [$request->input('moneda'), 'M']))]]);
        DB::transaction(function () use ($datos, $request, $servicio) {
            foreach ($servicio->conceptos($datos['operacion']) as $concepto => $etiqueta) {
                $clave = ['operacion' => $datos['operacion'], 'moneda' => $datos['moneda'], 'concepto' => $concepto];
                $id = $datos['cuentas'][$concepto] ?? null;
                if (!$id) { DB::table('conta_integracion_cuentas')->where($clave)->delete(); continue; }
                DB::table('conta_integracion_cuentas')->updateOrInsert($clave, ['cuenta_id' => $id, 'actualizado_por' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        return redirect()->route('contabilidad.integracion.configuracion', ['operacion' => $datos['operacion'], 'moneda' => $datos['moneda']])->with('success', 'Configuración guardada. Los comprobantes existentes no fueron modificados.');
    }

    public function generar(Request $request, IntegracionContableService $servicio)
    {
        $datos = $request->validate(['operacion' => ['required', Rule::in(array_keys(IntegracionContableService::OPERACIONES))], 'origen_id' => ['required', 'integer', 'min:1'], 'tipo_cambio' => ['nullable', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,5']]);
        $c = $servicio->generar($datos['operacion'], $datos['origen_id'], $request->user()->id, $datos['tipo_cambio'] ?? null);
        return redirect()->route('contabilidad.comprobantes.show', $c)->with('success', $c->estado === 'BORRADOR' ? 'Borrador generado. Revise el desglose antes de contabilizar.' : 'Esta operación ya está contabilizada; no se duplicó.');
    }
}
