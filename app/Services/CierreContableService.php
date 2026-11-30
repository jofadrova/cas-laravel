<?php
namespace App\Services;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, ContaPeriodo, User};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CierreContableService
{
    private function error(string $texto): never { throw ValidationException::withMessages(['cierre' => $texto]); }
    private function centavos($valor): int { return (int) round((float) $valor * 100); }

    public function saldos(int $gestion)
    {
        return DB::query()->fromSub(app(LibrosContablesService::class)->movimientos($gestion, 'BS'), 'm')
            ->select('cuenta_id', 'socio_id', 'moneda', 'tipo_cambio', 'cuenta_tipo as tipo', 'codigo_actual as codigo', 'nombre_actual as nombre')
            ->selectRaw('SUM(debe_original - haber_original) as saldo, SUM(debe - haber) as saldo_bs,
                SUM(CASE WHEN debe IS NULL OR haber IS NULL THEN 1 ELSE 0 END) as incompletas')
            ->groupBy('cuenta_id', 'socio_id', 'moneda', 'tipo_cambio', 'cuenta_tipo', 'codigo_actual', 'nombre_actual')->orderBy('codigo_actual')->get();
    }

    public function ejecutar(int $gestionId, array $datos, int $usuario): int
    {
        return DB::transaction(function () use ($gestionId, $datos, $usuario) {
            // Mismo bloqueo que la creación de gestiones. Períodos antes de gestión, como contabilización.
            User::orderBy('id')->lockForUpdate()->firstOrFail();
            $periodos = ContaPeriodo::where('gestion_id', $gestionId)->orderBy('id')->lockForUpdate()->get();
            $g = ContaGestion::lockForUpdate()->findOrFail($gestionId);
            if ($g->cerrada_at || DB::table('conta_cierres')->where('gestion_id', $g->id)->exists()) $this->error('La gestión ya está cerrada. No se duplicó el cierre.');
            if ($g->fin->toDateString() > now()->toDateString()) $this->error('No se puede cerrar una gestión antes de su fecha final.');
            if (ContaComprobante::whereIn('periodo_id', $periodos->pluck('id'))->where('estado', 'BORRADOR')->exists()) $this->error('Existen comprobantes en borrador. Resuélvalos antes del cierre.');
            $ultimo = $periodos->first(fn ($p) => $p->inicio <= $g->fin && $p->fin >= $g->fin);
            if (!$ultimo) $this->error('Falta el período de la fecha de cierre.');
            $saldos = $this->saldos($g->id);
            if ($saldos->isEmpty()) $this->error('La gestión no tiene movimientos contabilizados.');
            if ($saldos->sum('incompletas')) $this->error('Hay líneas sin conversión histórica a Bs. Corrija los registros antes de cerrar.');
            if ($saldos->whereNotIn('tipo', ['ACTIVO', 'PASIVO', 'PATRIMONIO', 'INGRESO', 'GASTO', 'ORDEN'])->isNotEmpty()) $this->error('Hay cuentas sin clasificación reconocida.');
            foreach ($saldos->groupBy(fn ($s) => $s->moneda.'|'.$s->tipo_cambio) as $grupo) {
                if ($grupo->sum(fn ($s) => $this->centavos($s->saldo)) || $grupo->sum(fn ($s) => $this->centavos($s->saldo_bs))) $this->error('Los saldos no cuadran por moneda y cotización histórica.');
            }
            $inicio = $g->fin->copy()->addDay();
            if (!empty($datos['gestion_siguiente_id'])) {
                $destino = ContaGestion::lockForUpdate()->findOrFail($datos['gestion_siguiente_id']);
                if ($destino->inicio->toDateString() !== $inicio->toDateString() || $destino->cerrada_at) $this->error('La siguiente gestión debe estar abierta e iniciar el día posterior al cierre.');
            } else {
                $fin = Carbon::parse($datos['fin_siguiente']);
                if ($fin < $inicio || $fin > $inicio->copy()->addYear()->subDay()) $this->error('La siguiente gestión debe durar entre un día y un año.');
                if (ContaGestion::where('nombre', $datos['nombre_siguiente'])->exists() || ContaGestion::where('inicio', '<=', $fin->toDateString())->where('fin', '>=', $inicio->toDateString())->exists()) $this->error('El nombre o las fechas de la siguiente gestión ya están en uso. Seleccione la gestión existente.');
                $destino = ContaGestion::create(['nombre' => $datos['nombre_siguiente'], 'inicio' => $inicio->toDateString(), 'fin' => $fin->toDateString(), 'creado_por' => $usuario]);
                for ($dia = $inicio->copy(); $dia <= $fin; $dia = $hasta->copy()->addDay()) {
                    $hasta = $dia->copy()->endOfMonth()->startOfDay()->min($fin);
                    $destino->periodos()->create(['inicio' => $dia->toDateString(), 'fin' => $hasta->toDateString()]);
                }
            }
            $destinoPeriodos = $destino->periodos()->lockForUpdate()->get();
            if (DB::table('conta_cierres')->where('gestion_siguiente_id', $destino->id)->exists() || ContaComprobante::whereIn('periodo_id', $destinoPeriodos->pluck('id'))->exists()) $this->error('La gestión de destino ya tiene comprobantes o una apertura por cierre. Debe estar vacía.');
            $primero = $destinoPeriodos->first(fn ($p) => $p->inicio->toDateString() === $inicio->toDateString());
            if (!$primero) $this->error('Falta el primer período de la siguiente gestión.');
            $cierreId = DB::table('conta_cierres')->insertGetId(['gestion_id' => $g->id, 'gestion_siguiente_id' => $destino->id, 'usuario_id' => $usuario, 'motivo' => $datos['motivo'], 'configuracion' => json_encode($datos), 'created_at' => now(), 'updated_at' => now()]);
            foreach ($saldos->whereIn('tipo', ['INGRESO', 'GASTO'])->groupBy(fn ($s) => $s->moneda.'|'.$s->tipo_cambio) as $grupo) {
                $lineas = []; $resultado = $resultadoBs = 0;
                foreach ($grupo as $s) {
                    $saldo = $this->centavos($s->saldo); $bs = $this->centavos($s->saldo_bs);
                    if ($saldo || $bs) $lineas[] = $this->linea($s->cuenta_id, -$saldo, -$bs, $s->socio_id);
                    $resultado += $saldo; $resultadoBs += $bs;
                }
                if (!$lineas) continue;
                if ($resultado || $resultadoBs) {
                    $cuentaId = $datos[$grupo->first()->moneda === 'B' ? 'cuenta_resultado_b' : 'cuenta_resultado_u'] ?? null;
                    $cuenta = $cuentaId ? ContaCuenta::find($cuentaId) : null;
                    if (!$cuenta || $cuenta->tipo !== 'PATRIMONIO') $this->error('Seleccione una cuenta de patrimonio para trasladar el resultado en '.$grupo->first()->moneda.'.');
                    $lineas[] = $this->linea($cuenta->id, $resultado, $resultadoBs, null);
                }
                $this->registrar($cierreId, $ultimo, $g->fin->toDateString(), 'CIERRE', $grupo->first()->moneda, $grupo->first()->tipo_cambio, $lineas, $usuario);
            }
            // Los saldos patrimoniales finales incluyen el resultado trasladado. No arrastra ingresos/gastos.
            foreach ($this->saldos($g->id)->whereIn('tipo', ['ACTIVO', 'PASIVO', 'PATRIMONIO', 'ORDEN'])->groupBy(fn ($s) => $s->moneda.'|'.$s->tipo_cambio) as $grupo) {
                $lineas = [];
                foreach ($grupo as $s) {
                    $saldo = $this->centavos($s->saldo); $bs = $this->centavos($s->saldo_bs);
                    if ($saldo || $bs) $lineas[] = $this->linea($s->cuenta_id, $saldo, $bs, $s->socio_id);
                }
                if ($lineas) $this->registrar($cierreId, $primero, $inicio->toDateString(), 'APERTURA', $grupo->first()->moneda, $grupo->first()->tipo_cambio, $lineas, $usuario);
            }
            foreach ($periodos as $p) {
                $p->update(['habilitado' => false, 'motivo' => 'Cierre contable #'.$cierreId, 'actualizado_por' => $usuario]);
                DB::table('conta_periodo_cambios')->insert(['periodo_id' => $p->id, 'habilitado' => false, 'motivo' => 'Cierre contable #'.$cierreId.' · '.$datos['motivo'], 'usuario_id' => $usuario, 'created_at' => now()]);
            }
            $g->forceFill(['cerrada_at' => now()])->save();
            // Destino bloqueado: el responsable habilita los períodos cuando corresponda.
            foreach ($destinoPeriodos as $p) {
                if ($p->habilitado) {
                    $p->update(['habilitado' => false, 'motivo' => 'Apertura por cierre #'.$cierreId, 'actualizado_por' => $usuario]);
                    DB::table('conta_periodo_cambios')->insert(['periodo_id' => $p->id, 'habilitado' => false, 'motivo' => 'Apertura por cierre #'.$cierreId, 'usuario_id' => $usuario, 'created_at' => now()]);
                }
            }
            return $cierreId;
        }, 3);
    }

    private function linea(int $cuenta, int $saldo, int $bs, ?int $socio): array
    {
        if (!$saldo || ($saldo > 0 && $bs < 0) || ($saldo < 0 && $bs > 0)) $this->error('Un saldo tiene diferencias de conversión que requieren ajuste previo. No se alteraron importes para forzar el cierre.');
        return ['cuenta_id' => $cuenta, 'socio_id' => $socio, 'debe' => max(0, $saldo) / 100, 'haber' => max(0, -$saldo) / 100, 'debe_bs' => max(0, $bs) / 100, 'haber_bs' => max(0, -$bs) / 100];
    }

    private function registrar(int $cierre, ContaPeriodo $periodo, string $fecha, string $tipo, string $moneda, $cambio, array $lineas, int $usuario): void
    {
        if (count($lineas) < 2) $this->error('El asiento automático no tiene una contrapartida válida.');
        $cuentas = ContaCuenta::whereIn('id', array_column($lineas, 'cuenta_id'))->lockForUpdate()->get()->keyBy('id');
        foreach ($lineas as &$linea) {
            $cuenta = $cuentas[$linea['cuenta_id']];
            if (!$cuenta->estado || !$cuenta->acepta_movimientos || !in_array($cuenta->moneda, [$moneda, 'M']) || ($cuenta->vigente_desde && $cuenta->vigente_desde->toDateString() > $fecha) || ($cuenta->vigente_hasta && $cuenta->vigente_hasta->toDateString() < $fecha)) $this->error('La cuenta '.$cuenta->codigo.' no admite movimientos en la fecha o moneda del traslado.');
            $linea += ['cuenta_codigo' => $cuenta->codigo, 'cuenta_nombre' => $cuenta->nombre, 'glosa' => $tipo.' de gestión · Cierre #'.$cierre];
        }
        unset($linea);
        foreach ([['debe', 'haber'], ['debe_bs', 'haber_bs']] as [$d, $h]) {
            if (collect($lineas)->sum(fn ($l) => $this->centavos($l[$d]) - $this->centavos($l[$h])) !== 0) $this->error('El traslado no cuadra en moneda original y Bs.');
        }
        // Única vía de publicación automática: importes históricos exactos, nunca recotizados.
        ContaGestion::whereKey($periodo->gestion_id)->lockForUpdate()->firstOrFail();
        $numero = (int) ContaComprobante::where('gestion_id', $periodo->gestion_id)->where('tipo', $tipo)->max('correlativo') + 1;
        $c = ContaComprobante::create(['periodo_id' => $periodo->id, 'gestion_id' => $periodo->gestion_id, 'fecha' => $fecha, 'tipo' => $tipo,
            'estado' => 'CONTABILIZADO', 'moneda' => $moneda, 'tipo_cambio' => $cambio, 'correlativo' => $numero,
            'numero' => 'G'.$periodo->gestion_id.'-'.$tipo.'-'.str_pad((string) $numero, 6, '0', STR_PAD_LEFT),
            'glosa' => $tipo.' automático de gestión', 'respaldo' => 'Cierre contable #'.$cierre, 'creado_por' => $usuario,
            'contabilizado_por' => $usuario, 'contabilizado_at' => now(), 'cierre_id' => $cierre]);
        $c->detalles()->createMany($lineas);
        DB::table('conta_comprobante_eventos')->insert(['comprobante_id' => $c->id, 'usuario_id' => $usuario, 'accion' => 'CONTABILIZADO', 'motivo' => 'Cierre #'.$cierre.' · Traslado de saldos históricos sin recotización.', 'created_at' => now()]);
    }
}
