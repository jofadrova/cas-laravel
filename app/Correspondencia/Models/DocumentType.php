<?php

namespace App\Correspondencia\Models;

use App\Correspondencia\Services\CitePatternRenderer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentType extends Model
{
    protected $connection = 'correspondencia';

    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'plural_name', 'abbreviation', 'slug', 'cite_pattern', 'has_own_cite', 'uses_routes', 'description', 'template_path', 'route_template_path', 'active'];

    protected function casts(): array
    {
        return ['has_own_cite' => 'boolean', 'uses_routes' => 'boolean', 'active' => 'boolean'];
    }

    public function citePreview(): ?string
    {
        return $this->cite_pattern ? app(CitePatternRenderer::class)->render($this->cite_pattern, CitePatternRenderer::exampleValues($this->abbreviation)) : null;
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
