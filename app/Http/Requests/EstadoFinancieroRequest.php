<?php

namespace App\Http\Requests;

use App\Models\ContaGestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EstadoFinancieroRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'gestion_id' => ['nullable', 'integer', 'exists:conta_gestiones,id'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'moneda' => ['nullable', Rule::in(['BS', 'B', 'U'])],
        ];
    }

    public function gestion(): ?ContaGestion
    {
        return $this->filled('gestion_id') ? ContaGestion::find($this->input('gestion_id')) : ContaGestion::orderByDesc('inicio')->first();
    }

    public function filtros(): array
    {
        $g = $this->gestion();
        return [
            'gestion_id' => $g?->id,
            'desde' => $this->route('estado') === 'balance-general' ? $g?->inicio->toDateString() : ($this->input('desde') ?: $g?->inicio->toDateString()),
            'hasta' => $this->input('hasta') ?: ($g ? max($g->inicio->toDateString(), min(now()->toDateString(), $g->fin->toDateString())) : null),
            'moneda' => $this->input('moneda') ?: 'BS',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) return;
            $g = $this->gestion();
            if (!$g) return;
            $f = $this->filtros();
            if ($f['desde'] < $g->inicio->toDateString() || $f['desde'] > $g->fin->toDateString()) $validator->errors()->add('desde', 'La fecha inicial debe pertenecer a la gestión seleccionada.');
            if ($f['hasta'] < $g->inicio->toDateString() || $f['hasta'] > $g->fin->toDateString()) $validator->errors()->add('hasta', 'La fecha de corte debe pertenecer a la gestión seleccionada.');
            if ($f['desde'] > $f['hasta']) $validator->errors()->add('hasta', 'La fecha de corte no puede ser anterior a la fecha inicial.');
        }];
    }

    public function messages(): array
    {
        return ['gestion_id.integer' => 'Seleccione una gestión válida.', 'gestion_id.exists' => 'La gestión seleccionada no existe.',
            'desde.date_format' => 'Ingrese una fecha inicial válida.', 'hasta.date_format' => 'Ingrese una fecha de corte válida.',
            'moneda.in' => 'Seleccione una presentación de moneda válida.'];
    }
}
