<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalCorrespondence extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['document_id', 'registered_by', 'updated_by', 'external_cite', 'external_document_date', 'sender_name', 'sender_job_title', 'sender_organization', 'origin', 'sender_contact', 'received_at', 'status', 'dispatched_at', 'dispatched_by'];

    protected function casts(): array
    {
        return ['external_document_date' => 'date', 'received_at' => 'datetime', 'dispatched_at' => 'datetime'];
    }

    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function registrar(): BelongsTo { return $this->belongsTo(User::class, 'registered_by'); }
    public function updater(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
    public function dispatcher(): BelongsTo { return $this->belongsTo(User::class, 'dispatched_by'); }
}
