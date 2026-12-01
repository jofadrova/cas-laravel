<?php

namespace App\Correspondencia\Services;

use App\Correspondencia\Models\DocumentSequence;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;
use Illuminate\Support\Facades\DB;

class DocumentCiteService
{
    public function next(DocumentType $type, Office $office, User $user, int $year, int $month): array
    {
        DB::connection('correspondencia')->table('document_sequences')->insertOrIgnore([
            'document_type_id' => $type->id,
            'office_id' => $office->id,
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DocumentSequence::query()
            ->where('document_type_id', $type->id)
            ->where('office_id', $office->id)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();

        $number = $sequence->last_number + 1;
        $sequence->update(['last_number' => $number]);
        $office->loadMissing('institution');

        $cite = app(CitePatternRenderer::class)->render((string) $type->cite_pattern, [
            'institucion' => $office->institution->full_acronym ?: $office->institution->route_code,
            'oficina' => $office->document_code,
            'tipo' => $type->abbreviation,
            'rubrica' => $user->rubric ?: '',
            'correlativo' => str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            'anio' => (string) $year,
            'mes' => str_pad((string) $month, 2, '0', STR_PAD_LEFT),
        ]);

        return [$cite, $number];
    }
}
