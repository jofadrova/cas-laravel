<?php

namespace App\Correspondencia\Services;

use InvalidArgumentException;

class CitePatternRenderer
{
    public const TOKENS = [
        'institucion' => 'Sigla institucional',
        'oficina' => 'Sigla de la oficina emisora',
        'tipo' => 'Abreviatura del tipo documental',
        'rubrica' => 'Rúbrica o iniciales del usuario emisor',
        'correlativo' => 'Número correlativo',
        'anio' => 'Año de emisión',
        'mes' => 'Mes de emisión',
    ];

    public function render(string $pattern, array $values): string
    {
        $this->validate($pattern);

        return preg_replace_callback('/\{([a-z]+)\}/u', fn (array $match): string => (string) ($values[$match[1]] ?? ''), $pattern);
    }

    public function validate(string $pattern): void
    {
        if (str_contains($pattern, '<?') || str_contains($pattern, '?>')) {
            throw new InvalidArgumentException('El patrón CITE no puede contener código PHP.');
        }
        preg_match_all('/\{([^{}]+)\}/u', $pattern, $matches);
        $invalid = array_diff(array_unique($matches[1]), array_keys(self::TOKENS));
        if ($invalid !== []) {
            throw new InvalidArgumentException('Variables CITE no permitidas: '.implode(', ', $invalid).'.');
        }
        $remainder = preg_replace('/\{[a-z]+\}/u', '', $pattern);
        if (str_contains($remainder, '{') || str_contains($remainder, '}')) {
            throw new InvalidArgumentException('El patrón CITE contiene llaves incompletas.');
        }
    }

    public static function exampleValues(string $abbreviation = 'INF'): array
    {
        return ['institucion' => 'CAS', 'oficina' => 'DAF', 'tipo' => $abbreviation ?: 'INF', 'rubrica' => 'JAP', 'correlativo' => '0001', 'anio' => now()->format('Y'), 'mes' => now()->format('m')];
    }
}
