<?php

namespace App\Correspondencia\Services;

use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\RouteSequence;
use Illuminate\Support\Facades\DB;

class RouteNumberService
{
    public function next(Institution $institution, int $year, string $kind = 'internal'): array
    {
        if (! in_array($kind, ['internal', 'external'], true)) {
            throw new \InvalidArgumentException('Tipo de hoja de ruta no permitido.');
        }
        DB::connection('correspondencia')->table('route_sequences')->insertOrIgnore([
            'institution_id' => $institution->id, 'year' => $year, 'kind' => $kind, 'last_number' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sequence = RouteSequence::query()->where('institution_id', $institution->id)->where('year', $year)->where('kind', $kind)->lockForUpdate()->firstOrFail();
        $number = $sequence->last_number + 1;
        $sequence->update(['last_number' => $number]);
        $prefix = $kind === 'external' ? $institution->route_code.'-E' : $institution->route_code;
        return [sprintf('%s/%d-%05d', $prefix, $year, $number), $number];
    }
}
