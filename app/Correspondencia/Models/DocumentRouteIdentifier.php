<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRouteIdentifier extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['kind', 'identifier', 'source', 'issued_at', 'metadata', 'registered_by'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'metadata' => 'array'];
    }

    public function route(): BelongsTo { return $this->belongsTo(DocumentRoute::class, 'document_route_id'); }
    public function registrar(): BelongsTo { return $this->belongsTo(User::class, 'registered_by'); }
}
