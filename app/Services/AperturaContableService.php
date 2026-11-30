<?php

namespace App\Services;

use App\Models\{ContaComprobante, ContaCuenta, ContaGestion, ContaPeriodo};
use Illuminate\Validation\ValidationException;

class AperturaContableService
{
    /** Se invoca dentro de la transacción de guardado o contabilización. */
    public function validar(ContaPeriodo $periodo, array $datos, ?int $excluir = null): void
    {
        $gestion = ContaGestion::whereKey($periodo->gestion_id)->lockForUpdate()->firstOrFail();
        if ($datos['fecha'] !== $gestion->inicio->toDateString()) {
            throw ValidationException::withMessages(['fecha' => 'La apertura debe tener la fecha de inicio de la gestión: '.$gestion->inicio->format('d/m/Y').'.']);
        }
        $existe = ContaComprobante::whereIn('periodo_id', $gestion->periodos()->select('id'))
            ->where('tipo', 'APERTURA')->where('moneda', $datos['moneda'])
            ->whereIn('estado', ['BORRADOR', 'CONTABILIZADO'])
            ->when($excluir, fn ($q) => $q->where('id', '<>', $excluir))->exists();
        if ($existe) {
            throw ValidationException::withMessages(['tipo' => 'Ya existe una apertura en esta moneda para la gestión. Edite el borrador existente o revierta la apertura contabilizada.']);
        }
        $ids = array_column($datos['detalles'], 'cuenta_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['detalles' => 'Registre un único saldo inicial por cuenta y moneda.']);
        }
        if (ContaCuenta::whereIn('id', $ids)->whereNotIn('tipo', ['ACTIVO', 'PASIVO', 'PATRIMONIO'])->exists()) {
            throw ValidationException::withMessages(['detalles' => 'La apertura admite únicamente cuentas de activo, pasivo y patrimonio.']);
        }
    }
}
