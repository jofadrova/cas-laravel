<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    protected $connection = 'correspondencia';

    use HasFactory, SoftDeletes;

    protected $fillable = ['document_type_id', 'office_id', 'created_by', 'recipient_user_id', 'via_user_id', 'via2_user_id', 'sequence_number', 'cite', 'document_date', 'recipient_name', 'recipient_job_title', 'via_name', 'via_job_title', 'via2_name', 'via2_job_title', 'reference', 'content_html', 'attachment_description', 'page_count', 'copy_to', 'notes', 'status'];

    protected function casts(): array
    {
        return ['document_date' => 'date', 'page_count' => 'integer', 'sequence_number' => 'integer'];
    }

    public function type(): BelongsTo { return $this->belongsTo(DocumentType::class, 'document_type_id'); }
    public function office(): BelongsTo { return $this->belongsTo(Office::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function recipient(): BelongsTo { return $this->belongsTo(User::class, 'recipient_user_id'); }
    public function viaUser(): BelongsTo { return $this->belongsTo(User::class, 'via_user_id'); }
    public function via2User(): BelongsTo { return $this->belongsTo(User::class, 'via2_user_id'); }
    public function files(): HasMany { return $this->hasMany(DocumentFile::class); }
    public function routeSheet(): HasOne { return $this->hasOne(DocumentRoute::class); }
    public function derivations(): HasMany { return $this->hasMany(DocumentDerivation::class); }
    public function archives(): HasMany { return $this->hasMany(DocumentArchive::class); }
    public function responseOrigin(): HasOne { return $this->hasOne(DocumentDerivation::class, 'response_document_id'); }
    public function externalCorrespondence(): HasOne { return $this->hasOne(ExternalCorrespondence::class); }
}
