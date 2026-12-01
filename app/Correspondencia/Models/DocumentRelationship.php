<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRelationship extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['user_id', 'parent_document_id', 'child_document_id'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function parent(): BelongsTo { return $this->belongsTo(Document::class, 'parent_document_id'); }
    public function child(): BelongsTo { return $this->belongsTo(Document::class, 'child_document_id'); }
}
