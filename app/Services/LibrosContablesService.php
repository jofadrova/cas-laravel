<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class LibrosContablesService
{
    public function movimientos(int $gestion, string $moneda): Builder
    {
        // Resuelve asociados de préstamos y pagos existentes sin modificar libros históricos.
        // Un pago de más de un titular no se atribuye íntegramente a ninguno.
        $prestamos = DB::table('solicitudes')->selectRaw("'PRESTAMO' as operacion, id_solicitud as origen_id, ide_per as socio_id");
        $cobros = fn ($tipo) => DB::table('pagos_cuotas as pc')->join('cuotas_solicitud as cs', 'cs.id', '=', 'pc.id_cuota_solicitud')
            ->join('solicitudes as s', 's.id_solicitud', '=', 'cs.id_solicitud')
            ->selectRaw('? as operacion, pc.id_pago as origen_id, MIN(s.ide_per) as socio_id', [$tipo])
            ->groupBy('pc.id_pago')->havingRaw('COUNT(DISTINCT s.ide_per) = 1');
        $amortizaciones = DB::table('amortizaciones_capital as a')->join('solicitudes as s', 's.id_solicitud', '=', 'a.id_solicitud')
            ->selectRaw("'AMORTIZACION' as operacion, a.id_pago as origen_id, MIN(s.ide_per) as socio_id")
            ->groupBy('a.id_pago')->havingRaw('COUNT(DISTINCT s.ide_per) = 1');
        $fuentes = $prestamos->unionAll($cobros('COBRO'))->unionAll($cobros('COBRO_MENSUAL'))->unionAll($amortizaciones);
        $debe = $moneda === 'BS' ? 'd.debe_bs' : 'd.debe';
        $haber = $moneda === 'BS' ? 'd.haber_bs' : 'd.haber';
        $q = DB::table('conta_comprobante_detalles as d')
            ->join('conta_comprobantes as c', 'c.id', '=', 'd.comprobante_id')
            ->join('conta_cuentas as cuenta', 'cuenta.id', '=', 'd.cuenta_id')
            ->leftJoin('conta_comprobantes as original', 'original.id', '=', 'c.reversion_de_id')
            ->leftJoin('conta_integracion_operaciones as o', 'o.id', '=', DB::raw('COALESCE(c.integracion_id, original.integracion_id)'))
            ->leftJoinSub($fuentes, 'fuente', fn ($j) => $j->on('fuente.operacion', '=', 'o.operacion')->on('fuente.origen_id', '=', 'o.origen_id'))
            ->leftJoin('socios as socio', 'socio.id', '=', DB::raw('COALESCE(d.socio_id, fuente.socio_id)'))
            ->where('c.gestion_id', $gestion)->whereNotNull('c.contabilizado_at')->whereIn('c.estado', ['CONTABILIZADO', 'REVERTIDO'])
            ->select(['d.id', 'd.cuenta_id', 'c.id as comprobante_id', 'c.fecha', 'c.numero', 'c.tipo', 'c.estado', 'c.moneda', 'c.respaldo', 'c.reversion_de_id',
                'c.tipo_cambio', 'cuenta.tipo as cuenta_tipo', 'd.debe as debe_original', 'd.haber as haber_original',
                'cuenta.codigo as codigo_actual', 'cuenta.nombre as nombre_actual', 'socio.id as socio_id', 'socio.nombres', 'socio.paterno', 'socio.materno'])
            ->selectRaw('COALESCE(d.cuenta_codigo, cuenta.codigo) as codigo, COALESCE(d.cuenta_nombre, cuenta.nombre) as cuenta, COALESCE(d.glosa, c.glosa) as glosa')
            ->selectRaw("$debe as debe, $haber as haber");
        if ($moneda !== 'BS') $q->where('c.moneda', $moneda);
        return $q;
    }

    public function consulta(array $f): Builder
    {
        $q = DB::query()->fromSub($this->movimientos($f['gestion_id'], $f['moneda']), 'm');
        if (!empty($f['cuenta_id'])) $q->where('cuenta_id', $f['cuenta_id']);
        if (!empty($f['socio_id'])) $q->where('socio_id', $f['socio_id']);
        if (!empty($f['sin_asociado'])) $q->whereNull('socio_id');
        return $q;
    }

    public function totales(Builder $q, string $desde, string $hasta): object
    {
        return (clone $q)->where('fecha', '<', \Carbon\Carbon::parse($hasta)->addDay()->toDateString())->selectRaw(
            'COALESCE(SUM(CASE WHEN fecha < ? THEN debe - haber ELSE 0 END), 0) as inicial,
             COALESCE(SUM(CASE WHEN fecha >= ? THEN debe ELSE 0 END), 0) as debe,
             COALESCE(SUM(CASE WHEN fecha >= ? THEN haber ELSE 0 END), 0) as haber', [$desde, $desde, $desde])->first();
    }

    public function balance(array $f): Builder
    {
        $q = $this->consulta($f)->where('fecha', '<', \Carbon\Carbon::parse($f['hasta'])->addDay()->toDateString())
            ->select('cuenta_id', 'codigo_actual as codigo', 'nombre_actual as cuenta')
            ->selectRaw('SUM(CASE WHEN fecha < ? THEN debe - haber ELSE 0 END) as inicial,
                SUM(CASE WHEN fecha >= ? THEN debe ELSE 0 END) as debe,
                SUM(CASE WHEN fecha >= ? THEN haber ELSE 0 END) as haber,
                SUM(debe - haber) as saldo', [$f['desde'], $f['desde'], $f['desde']])
            ->groupBy('cuenta_id', 'codigo_actual', 'nombre_actual');
        return DB::query()->fromSub($q, 'b');
    }

    public function libro(array $f): Builder
    {
        // El acumulado se calcula antes de recortar fechas o páginas; nunca reinicia en la página 2.
        $q = $this->consulta($f)->where('fecha', '<', \Carbon\Carbon::parse($f['hasta'])->addDay()->toDateString())->select('m.*')
            ->selectRaw('SUM(debe - haber) OVER (PARTITION BY cuenta_id ORDER BY fecha, comprobante_id, id ROWS UNBOUNDED PRECEDING) as saldo');
        return DB::query()->fromSub($q, 'libro')->where('fecha', '>=', $f['desde'])->orderBy('fecha')->orderBy('comprobante_id')->orderBy('id');
    }
}
