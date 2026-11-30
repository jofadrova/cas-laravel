<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EstadosFinancierosService
{
    public const RUBROS = ['ACTIVO' => 'Activo', 'PASIVO' => 'Pasivo', 'PATRIMONIO' => 'Patrimonio', 'INGRESO' => 'Ingresos', 'GASTO' => 'Gastos', 'ORDEN' => 'Cuentas de orden'];

    public function calcular(array $f): array
    {
        $debe = $f['moneda'] === 'BS' ? 'd.debe_bs' : 'd.debe';
        $haber = $f['moneda'] === 'BS' ? 'd.haber_bs' : 'd.haber';
        $q = DB::table('conta_comprobante_detalles as d')->join('conta_comprobantes as c', 'c.id', '=', 'd.comprobante_id')
            ->join('conta_cuentas as cuenta', 'cuenta.id', '=', 'd.cuenta_id')
            ->where('c.gestion_id', $f['gestion_id'])->whereNotNull('c.contabilizado_at')
            ->whereIn('c.estado', ['CONTABILIZADO', 'REVERTIDO'])->where('c.fecha', '>=', $f['desde'])
            ->where('c.fecha', '<', Carbon::parse($f['hasta'])->addDay()->toDateString());
        if ($f['moneda'] !== 'BS') $q->where('c.moneda', $f['moneda']);
        // La regularización no borra los ingresos y gastos del estado de resultados histórico.
        if (!empty($f['excluir_cierre'])) $q->where('c.tipo', '<>', 'CIERRE');
        $cuentas = $q->select('cuenta.id', 'cuenta.codigo', 'cuenta.nombre', 'cuenta.tipo')
            ->selectRaw("SUM($debe) as debe, SUM($haber) as haber, SUM(CASE WHEN $debe IS NULL OR $haber IS NULL THEN 1 ELSE 0 END) as incompletas")
            ->groupBy('cuenta.id', 'cuenta.codigo', 'cuenta.nombre', 'cuenta.tipo')->orderBy('cuenta.codigo')->get();
        $totales = array_fill_keys(array_keys(self::RUBROS), 0);
        $debitos = $creditos = 0;
        foreach ($cuentas as $cuenta) {
            $d = (int) round($cuenta->debe * 100); $h = (int) round($cuenta->haber * 100);
            $debitos += $d; $creditos += $h;
            // El signo depende del rubro: las cuentas regularizadoras restan, no se convierten a absolutos.
            $cuenta->centavos = in_array($cuenta->tipo, ['PASIVO', 'PATRIMONIO', 'INGRESO']) ? $h - $d : $d - $h;
            if (array_key_exists($cuenta->tipo, $totales)) $totales[$cuenta->tipo] += $cuenta->centavos;
        }
        $resultado = $totales['INGRESO'] - $totales['GASTO'];
        return [
            'grupos' => $cuentas->groupBy('tipo'), 'totales' => $totales, 'resultado' => $resultado,
            'pasivoPatrimonio' => $totales['PASIVO'] + $totales['PATRIMONIO'] + $resultado,
            'diferencia' => $totales['ACTIVO'] - $totales['PASIVO'] - $totales['PATRIMONIO'] - $resultado,
            'descuadreAsientos' => $debitos - $creditos,
            'sinClasificar' => $cuentas->whereNotIn('tipo', array_keys(self::RUBROS)),
            'incompletas' => (int) $cuentas->sum('incompletas'), 'sinMovimientos' => $cuentas->isEmpty(),
        ];
    }
}
