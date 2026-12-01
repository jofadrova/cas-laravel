<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRoute extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['created_by', 'sequence_number', 'route_number', 'kind', 'status'];
    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function derivations(): HasMany { return $this->hasMany(DocumentDerivation::class, 'document_id', 'document_id'); }
    public function identifiers(): HasMany { return $this->hasMany(DocumentRouteIdentifier::class); }
}
