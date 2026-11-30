<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePrestamoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación.
     */
    public function rules(): array
    {
        return [

            'id_socio' => [
                'required',
                'exists:socios,id',
            ],

            'tipo_prestamo' => [
                'required',
                'exists:tasa,id_tasa',
            ],

            'id_garante1' => [
                'nullable',
                'exists:socios,id',
                'different:id_socio',
            ],

            'id_garante2' => [
                'nullable',
                'exists:socios,id',
                'different:id_socio',
                'different:id_garante1',
            ],

            'monto' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
            ],

            'plazo' => [
                'required',
                'integer',
                'gt:0',
            ],

            'asiento' => [
                'required',
                'integer',
                \Illuminate\Validation\Rule::exists('conta_comprobantes', 'id')
                    ->where(fn ($q) => $q->where('tipo', 'EGRESO')->where('estado', 'CONTABILIZADO')
                        ->whereNull('integracion_id')->whereNull('reversion_de_id')->whereNotNull('numero')),
            ],

            'fechaPrestamo' => [
                'required',
                'date',
            ],

            'motivo' => [
                'required',
                'string',
                'max:200',
            ],
            'cronograma' => [
                'required',
                'json',
            ],
            'tipo_cambio' => [
                'required',
                'numeric',
                'gt:0',
            ],

        ];
    }

    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $validator) {
            if ($validator->errors()->isNotEmpty()) return;
            $tipo = \App\Models\Tasa::find($this->input('tipo_prestamo'));
            if ($this->input('monto') > $tipo->monto_max) $validator->errors()->add('monto', 'El monto excede el máximo permitido para este tipo de préstamo.');
            if ($this->input('plazo') > $tipo->plazo_max) $validator->errors()->add('plazo', 'El plazo excede el máximo permitido para este tipo de préstamo.');
            for ($i = 1; $i <= min(2, (int) $tipo->garante); $i++) {
                if (!$this->filled('id_garante'.$i)) $validator->errors()->add('id_garante'.$i, 'Debe seleccionar el garante '.$i.'.');
            }
            $existente = \App\Models\Prestamo::where('ide_per', $this->input('id_socio'))->where('tipo_prestamo', $tipo->id_tasa)->whereIn('estado', ['AC', 'PE']);
            if ($this->route('prestamo')) $existente->where('id_solicitud', '<>', $this->route('prestamo')->getKey());
            if ($existente->exists()) $validator->errors()->add('id_socio', 'El asociado ya tiene un préstamo activo de este tipo.');
            $cronograma = json_decode($this->input('cronograma'), true);
            if (!is_array($cronograma) || !array_is_list($cronograma) || count($cronograma) !== (int) $this->input('plazo')) {
                $validator->errors()->add('cronograma', 'Espere a que se calcule el cronograma completo antes de guardar.');
            } else {
                $detalle = \Illuminate\Support\Facades\Validator::make(['filas' => $cronograma], [
                    'filas.*.fecha' => ['required', 'date'], 'filas.*.numero' => ['required', 'integer', 'min:1', 'distinct'],
                    ...collect(['cuota', 'capital', 'interes', 'min_defensa', 'itf', 'reposicion', 'saldo'])->mapWithKeys(fn ($campo) => ['filas.*.'.$campo => ['required', 'numeric', 'min:0']])->all(),
                ]);
                if ($detalle->fails()) $validator->errors()->add('cronograma', 'El cronograma no es válido. Vuelva a calcularlo.');
            }
        }];
    }

    /**
     * Mensajes personalizados.
     */
    public function messages(): array
    {
        return [

            'id_socio.required'        => 'Debe seleccionar un socio.',
            'id_socio.exists'          => 'El socio seleccionado no es válido.',

            'tipo_prestamo.required'  => 'Debe seleccionar un tipo de préstamo.',
            'tipo_prestamo.exists'    => 'El tipo de préstamo seleccionado no es válido.',

            'id_garante1.exists'      => 'El primer garante seleccionado no es válido.',
            'id_garante2.exists'      => 'El segundo garante seleccionado no es válido.',

            'monto.required'          => 'Debe ingresar el monto del préstamo.',
            'monto.numeric'           => 'El monto debe ser un valor numérico.',
            'monto.gt'                => 'El monto debe ser mayor a cero.',

            'plazo.required'          => 'Debe ingresar el plazo del préstamo.',
            'plazo.integer'           => 'El plazo debe ser un número entero.',
            'plazo.gt'                => 'El plazo debe ser mayor a cero.',

            'asiento.required'        => 'Debe seleccionar un comprobante de egreso.',
            'asiento.integer'         => 'Seleccione un comprobante de egreso de la lista.',
            'asiento.exists'          => 'El egreso debe estar contabilizado, vigente y disponible para vincular.',
            'asiento.max'             => 'El número de asiento no puede exceder los 20 caracteres.',

            'fechaPrestamo.required'  => 'Debe seleccionar la fecha del préstamo.',
            'fechaPrestamo.date'      => 'La fecha del préstamo no es válida.',

            'motivo.required'         => 'Debe ingresar el motivo del préstamo.',
            'motivo.max'              => 'El motivo no puede exceder los 200 caracteres.',
            'id_garante1.different'   => 'El solicitante no puede ser su propio garante.',
            'id_garante2.different'   => 'El segundo garante debe ser distinto del solicitante y del primer garante.',
            'cronograma.required'    => 'Espere a que se calcule el cronograma antes de guardar.',
            'cronograma.json'        => 'El cronograma no es válido. Vuelva a calcularlo.',
            'tipo_cambio.required'        => 'Debe introducir el Tipo de Cambio del Comprobante.',
            'tipo_cambio.gt'       => 'El tipo de cambio debe ser mayor a cero.',

        ];
    }

    /**
     * Nombres amigables de los campos.
     */
    public function attributes(): array
    {
        return [
            'id_socio'       => 'socio',
            'tipo_prestamo'  => 'tipo de préstamo',
            'id_garante1'    => 'garante 1',
            'id_garante2'    => 'garante 2',
            'monto'          => 'monto',
            'plazo'          => 'plazo',
            'asiento'        => 'asiento',
            'fecha'          => 'fecha del préstamo',
            'motivo'         => 'motivo',
            'tipo_cambio'    => 'tipo_cambio'
        ];
    }
}
