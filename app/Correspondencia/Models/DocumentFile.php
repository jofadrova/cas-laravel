<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentFile extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['uploaded_by', 'original_name', 'path', 'mime_type', 'size'];
    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
