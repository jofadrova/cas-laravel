<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class DocumentDerivation extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['created_by', 'source_office_id', 'sender_name', 'sender_job_title', 'sender_office_name', 'sender_office_acronym', 'sender_institution_name', 'derived_to', 'recipient_name', 'recipient_job_title', 'target_office_id', 'recipient_office_name', 'recipient_office_acronym', 'recipient_institution_name', 'type', 'action', 'instructions', 'urgent', 'response_due_at', 'status', 'received_at', 'received_by', 'attended_at', 'attended_by', 'final_response', 'response_document_id', 'responded_at', 'responded_by', 'concluded_at', 'concluded_by', 'cancelled_at', 'cancelled_by'];

    protected function casts(): array
    {
        return ['urgent' => 'boolean', 'response_due_at' => 'date', 'received_at' => 'datetime', 'attended_at' => 'datetime', 'responded_at' => 'datetime', 'concluded_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function sourceOffice(): BelongsTo { return $this->belongsTo(Office::class, 'source_office_id'); }
    public function target(): BelongsTo { return $this->belongsTo(User::class, 'derived_to'); }
    public function targetOffice(): BelongsTo { return $this->belongsTo(Office::class, 'target_office_id'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }
    public function attendant(): BelongsTo { return $this->belongsTo(User::class, 'attended_by'); }
    public function responder(): BelongsTo { return $this->belongsTo(User::class, 'responded_by'); }
    public function concluder(): BelongsTo { return $this->belongsTo(User::class, 'concluded_by'); }
    public function responseDocument(): BelongsTo { return $this->belongsTo(Document::class, 'response_document_id'); }

    protected function senderDisplayName(): Attribute { return Attribute::get(fn () => $this->sender_name ?: $this->creator?->name ?: 'Usuario no disponible'); }
    protected function senderDisplayJobTitle(): Attribute { return Attribute::get(fn () => $this->sender_job_title ?: $this->creator?->job_title ?: 'Sin cargo registrado'); }
    protected function senderDisplayOffice(): Attribute { return Attribute::get(fn () => $this->sender_office_name ?: $this->sourceOffice?->name ?: $this->creator?->office?->name ?: 'Sin oficina registrada'); }
    protected function recipientDisplayName(): Attribute { return Attribute::get(fn () => $this->recipient_name ?: $this->target?->name ?: 'Usuario no disponible'); }
    protected function recipientDisplayJobTitle(): Attribute { return Attribute::get(fn () => $this->recipient_job_title ?: $this->target?->job_title ?: 'Sin cargo registrado'); }
    protected function recipientDisplayOffice(): Attribute { return Attribute::get(fn () => $this->recipient_office_name ?: $this->targetOffice?->name ?: $this->target?->office?->name ?: 'Sin oficina registrada'); }
}
