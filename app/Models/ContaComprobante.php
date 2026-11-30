<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContaComprobante extends Model {
    protected $guarded = ['id'];
    protected function casts(): array { return ['fecha'=>'date', 'origen_datos'=>'array']; }
    public function detalles() { return $this->hasMany(ContaComprobanteDetalle::class, 'comprobante_id'); }
    public function original() { return $this->belongsTo(self::class, 'reversion_de_id'); }
    public function reversion() { return $this->hasOne(self::class, 'reversion_de_id'); }
    // El original revertido sigue formando parte del libro: se compensa con su reversión.
    public function scopeContabilizados($query) { return $query->whereNotNull('contabilizado_at')->whereIn('estado', ['CONTABILIZADO', 'REVERTIDO']); }
}
