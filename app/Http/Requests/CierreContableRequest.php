<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CierreContableRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'gestion_siguiente_id' => ['nullable', 'integer', 'exists:conta_gestiones,id', Rule::notIn([$this->route('gestion')->id])],
            'nombre_siguiente' => ['nullable', 'required_without:gestion_siguiente_id', 'string', 'max:100'],
            'fin_siguiente' => ['nullable', 'required_without:gestion_siguiente_id', 'date_format:Y-m-d'],
            'cuenta_resultado_b' => ['nullable', 'integer', 'exists:conta_cuentas,id'],
            'cuenta_resultado_u' => ['nullable', 'integer', 'exists:conta_cuentas,id'],
            'motivo' => ['required', 'string', 'min:10', 'max:2000'],
            'confirmar' => ['accepted'],
        ];
    }
    public function messages(): array {
        return ['confirmar.accepted' => 'Confirme que revisó la conciliación y desea cerrar definitivamente la gestión.',
            'required' => 'El campo :attribute es obligatorio.', 'required_without' => 'Complete :attribute para crear la siguiente gestión.',
            'exists' => 'La selección de :attribute no existe.', 'date_format' => 'Ingrese una fecha válida para :attribute.',
            'min.string' => 'El motivo debe tener al menos :min caracteres.', 'max.string' => ':attribute no puede superar :max caracteres.',
            'not_in' => 'La gestión de destino debe ser distinta de la que se cierra.', 'integer' => 'Seleccione un valor válido para :attribute.'];
    }
}
