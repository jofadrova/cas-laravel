<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentFolder extends Model
{
    protected $connection = 'correspondencia';

    protected $fillable = ['user_id', 'name'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function archives(): HasMany { return $this->hasMany(DocumentArchive::class); }
}
