<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentArchive extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['user_id', 'document_id', 'document_folder_id', 'document_derivation_id', 'previous_derivation_status', 'archived_at', 'unarchived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime', 'unarchived_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function folder(): BelongsTo { return $this->belongsTo(DocumentFolder::class, 'document_folder_id'); }
    public function derivation(): BelongsTo { return $this->belongsTo(DocumentDerivation::class, 'document_derivation_id'); }
}
