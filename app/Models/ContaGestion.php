<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContaGestion extends Model
{
    protected $table = 'conta_gestiones';
    protected $fillable = ['nombre', 'inicio', 'fin', 'creado_por'];
    protected function casts(): array
    {
        return ['inicio' => 'date', 'fin' => 'date', 'cerrada_at' => 'datetime'];
    }
    public function periodos()
    {
        return $this->hasMany(ContaPeriodo::class, 'gestion_id')->orderBy('inicio');
    }
}
