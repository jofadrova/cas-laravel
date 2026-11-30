<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContaPeriodo extends Model
{
    protected $table = 'conta_periodos';
    protected $fillable = ['gestion_id', 'inicio', 'fin', 'habilitado', 'motivo', 'actualizado_por'];
    protected function casts(): array
    {
        return ['inicio' => 'date', 'fin' => 'date', 'habilitado' => 'boolean'];
    }
    public function scopeParaFecha($query, string $fecha)
    {
        return $query->where('habilitado', true)->whereDate('inicio', '<=', $fecha)->whereDate('fin', '>=', $fecha)
            ->whereIn('gestion_id', ContaGestion::whereNull('cerrada_at')->select('id'));
    }
}
