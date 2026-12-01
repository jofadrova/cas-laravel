<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Office extends Model
{
    protected $connection = 'correspondencia';

    protected static function newFactory()
    {
        return \Database\Factories\Correspondencia\OfficeFactory::new();
    }


    use HasFactory, SoftDeletes;

    protected $fillable = [
        'institution_id',
        'parent_id',
        'name',
        'acronym',
        'document_code',
        'document_header',
        'sort_order',
        'active',
        'root_guard',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function descendantIds(): Collection
    {
        $descendants = collect();
        $pending = collect([$this->id]);

        while ($pending->isNotEmpty()) {
            $children = self::whereIn('parent_id', $pending)->pluck('id');
            $descendants = $descendants->merge($children);
            $pending = $children;
        }

        return $descendants->unique()->values();
    }
}
