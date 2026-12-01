<?php

namespace Tests\Unit\Correspondencia;

use App\Correspondencia\Services\CitePatternRenderer;
use InvalidArgumentException;
use Tests\TestCase;

class CitePatternRendererTest extends TestCase
{
    public function test_it_renders_a_cite_only_from_allowed_values(): void
    {
        $result = app(CitePatternRenderer::class)->render('{institucion}-{oficina}-{tipo}-{correlativo}/{anio}', ['institucion' => 'ABC', 'oficina' => 'DAF', 'tipo' => 'INF', 'correlativo' => '0042', 'anio' => '2026']);
        $this->assertSame('ABC-DAF-INF-0042/2026', $result);
    }

    public function test_it_rejects_unknown_tokens(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(CitePatternRenderer::class)->validate('{institucion}-{codigo_php}');
    }

    public function test_it_includes_the_issuing_users_rubric(): void
    {
        $result = app(CitePatternRenderer::class)->render('{institucion}-{rubrica}-{correlativo}/{anio}', ['institucion' => 'CAS', 'rubrica' => 'JAP', 'correlativo' => '0021', 'anio' => '2026']);

        $this->assertSame('CAS-JAP-0021/2026', $result);
    }
}
