<?php

namespace App\Services;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, ContaPeriodo};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContabilizacionService
{
    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['comprobante' => $mensaje]);
    }

    public function contabilizar(int $id, int $usuario): ContaComprobante
    {
        return DB::transaction(function () use ($id, $usuario) {
            $c = ContaComprobante::lockForUpdate()->findOrFail($id);
            if ($c->estado !== 'BORRADOR') $this->error('Solo se puede contabilizar un borrador.');
            app(IntegracionContableService::class)->validarOrigen($c);
            $periodo = ContaPeriodo::whereKey($c->periodo_id)->lockForUpdate()->firstOrFail();
            if (ContaGestion::whereKey($periodo->gestion_id)->lockForUpdate()->firstOrFail()->cerrada_at) $this->error('La gestión está cerrada y no admite contabilización.');
            $fecha = $c->fecha->toDateString();
            if (!$periodo->habilitado || $fecha < $periodo->inicio->toDateString() || $fecha > $periodo->fin->toDateString()) {
                $this->error('La fecha debe pertenecer al período habilitado del comprobante.');
            }
            if (!in_array($c->tipo, ['INGRESO', 'EGRESO', 'TRASPASO', 'APERTURA']) || !in_array($c->moneda, ['B', 'U'])
                || $c->tipo_cambio <= 0 || ($c->moneda === 'B' && (float) $c->tipo_cambio !== 1.0)
                || !trim($c->glosa) || !trim($c->respaldo)) $this->error('Revise los datos generales del comprobante.');
            $lineas = $c->detalles()->lockForUpdate()->get();
            if ($lineas->count() < 2) $this->error('El comprobante requiere al menos dos líneas.');
            if ($c->tipo === 'APERTURA') {
                app(AperturaContableService::class)->validar($periodo, [
                    'fecha' => $fecha, 'moneda' => $c->moneda, 'detalles' => $lineas->toArray(),
                ], $c->id);
            }
            $cuentas = ContaCuenta::whereIn('id', $lineas->pluck('cuenta_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $debe = $haber = $debeBs = $haberBs = 0;
            foreach ($lineas as $linea) {
                $cuenta = $cuentas->get($linea->cuenta_id);
                if (!$cuenta || !$cuenta->estado || !$cuenta->acepta_movimientos
                    || !in_array($cuenta->moneda, [$c->moneda, 'M'])
                    || ($cuenta->vigente_desde && $cuenta->vigente_desde->toDateString() > $fecha)
                    || ($cuenta->vigente_hasta && $cuenta->vigente_hasta->toDateString() < $fecha)) {
                    $this->error('Las cuentas deben estar activas, vigentes y admitir movimientos en la moneda seleccionada.');
                }
                $d = (int) round($linea->debe * 100); $h = (int) round($linea->haber * 100);
                if ($d < 0 || $h < 0 || (($d > 0) === ($h > 0))) $this->error('Cada línea debe tener un importe positivo solo en Debe o Haber.');
                $db = (int) round($d * $c->tipo_cambio); $hb = (int) round($h * $c->tipo_cambio);
                $debe += $d; $haber += $h; $debeBs += $db; $haberBs += $hb;
                $linea->update(['cuenta_codigo' => $cuenta->codigo, 'cuenta_nombre' => $cuenta->nombre, 'debe_bs' => $db / 100, 'haber_bs' => $hb / 100]);
            }
            if ($debe !== $haber || $debeBs !== $haberBs) $this->error('Debe y Haber deben cuadrar en moneda original y en bolivianos, incluyendo redondeos.');
            $this->numerar($c, $periodo, $usuario);
            $this->evento($c, $usuario, 'CONTABILIZADO', 'Contabilización definitiva de '.$c->numero);
            app(IntegracionContableService::class)->sincronizar($c, 'CONTABILIZADO');
            return $c;
        }, 3);
    }

    public function revertir(int $id, string $fecha, string $motivo, int $usuario): ContaComprobante
    {
        return DB::transaction(function () use ($id, $fecha, $motivo, $usuario) {
            $original = ContaComprobante::lockForUpdate()->findOrFail($id);
            if ($original->cierre_id) $this->error('Los asientos de cierre y apertura automática no admiten reversión individual.');
            $periodoOriginal = ContaPeriodo::whereKey($original->periodo_id)->lockForUpdate()->firstOrFail();
            if (ContaGestion::whereKey($periodoOriginal->gestion_id)->lockForUpdate()->firstOrFail()->cerrada_at) $this->error('No se puede revertir un comprobante de una gestión cerrada.');
            if ($original->estado !== 'CONTABILIZADO' || $original->reversion_de_id
                || ContaComprobante::where('reversion_de_id', $id)->exists()) $this->error('El comprobante no admite otra reversión.');
            if ($fecha < $original->fecha->toDateString()) $this->error('La reversión no puede ser anterior al comprobante original.');
            if ($original->tipo === 'APERTURA' && $fecha !== $original->fecha->toDateString()) {
                $this->error('La reversión de apertura debe usar la fecha original para conservar los saldos iniciales. Habilite ese período para corregirla.');
            }
            $periodo = ContaPeriodo::paraFecha($fecha)->lockForUpdate()->first();
            if (!$periodo) $this->error('La reversión requiere una fecha en un período habilitado.');
            // Conserva la moneda, cotización y valores originales para neutralizar el asiento exactamente.
            $reversion = ContaComprobante::create([
                'periodo_id' => $periodo->id, 'fecha' => $fecha, 'tipo' => 'TRASPASO', 'estado' => 'BORRADOR',
                'glosa' => 'Reversión de '.$original->numero.': '.$motivo, 'respaldo' => $original->numero,
                'moneda' => $original->moneda, 'tipo_cambio' => $original->tipo_cambio,
                'creado_por' => $usuario, 'reversion_de_id' => $id,
            ]);
            foreach ($original->detalles as $linea) {
                $reversion->detalles()->create([
                    ...($linea->socio_id ? ['socio_id' => $linea->socio_id] : []),
                    'cuenta_id' => $linea->cuenta_id, 'glosa' => $linea->glosa,
                    'debe' => $linea->haber, 'haber' => $linea->debe,
                    'debe_bs' => $linea->haber_bs, 'haber_bs' => $linea->debe_bs,
                    'cuenta_codigo' => $linea->cuenta_codigo, 'cuenta_nombre' => $linea->cuenta_nombre,
                ]);
            }
            $this->numerar($reversion, $periodo, $usuario);
            $original->update(['estado' => 'REVERTIDO']);
            app(IntegracionContableService::class)->sincronizar($original, 'REVERTIDO');
            $this->evento($original, $usuario, 'REVERTIDO', $motivo.' · Reversión: '.$reversion->numero);
            $this->evento($reversion, $usuario, 'CONTABILIZADO', $motivo.' · Original: '.$original->numero);
            return $reversion;
        }, 3);
    }

    private function numerar(ContaComprobante $c, ContaPeriodo $periodo, int $usuario): void
    {
        // Una fila estable serializa la numeración por gestión, incluso para el primer comprobante.
        ContaGestion::whereKey($periodo->gestion_id)->lockForUpdate()->firstOrFail();
        $ultimo = ContaComprobante::where('gestion_id', $periodo->gestion_id)->where('tipo', $c->tipo)
            ->whereNotNull('correlativo')->orderByDesc('correlativo')->lockForUpdate()->first();
        $numero = ($ultimo?->correlativo ?? 0) + 1;
        $c->update([
            'gestion_id' => $periodo->gestion_id, 'correlativo' => $numero,
            'numero' => 'G'.$periodo->gestion_id.'-'.$c->tipo.'-'.str_pad((string) $numero, 6, '0', STR_PAD_LEFT),
            'estado' => 'CONTABILIZADO', 'contabilizado_por' => $usuario, 'contabilizado_at' => now(),
        ]);
    }

    private function evento(ContaComprobante $c, int $usuario, string $accion, string $motivo): void
    {
        DB::table('conta_comprobante_eventos')->insert([
            'comprobante_id' => $c->id, 'usuario_id' => $usuario, 'accion' => $accion,
            'motivo' => $motivo, 'created_at' => now(),
        ]);
    }
}
