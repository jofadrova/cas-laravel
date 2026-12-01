<?php

namespace App\Correspondencia\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends Model
{
    protected $connection = 'correspondencia';

    protected static function newFactory()
    {
        return \Database\Factories\Correspondencia\InstitutionFactory::new();
    }


    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'full_acronym',
        'route_code',
        'address',
        'phones',
        'logo_path',
        'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function offices(): HasMany
    {
        return $this->hasMany(Office::class)->orderBy('sort_order')->orderBy('name');
    }
}
