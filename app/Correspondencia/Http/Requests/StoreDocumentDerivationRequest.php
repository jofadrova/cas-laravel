<?php

namespace App\Correspondencia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentDerivationRequest extends FormRequest
{
    public const ACTIONS = ['Atender', 'Responder', 'Revisar', 'Tomar conocimiento', 'Preparar informe', 'Archivar', 'Atención urgente'];

    public function authorize(): bool
    {
        $document = $this->route('document');
        return $this->user() && ($this->user()->is_admin || $document?->created_by === $this->user()->id
            || $document?->derivations()->where('derived_to', $this->user()->id)->whereIn('status', ['pending', 'in_progress'])->exists());
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['urgent' => $this->boolean('urgent'), 'instructions' => trim((string) $this->instructions)]);
    }

    public function rules(): array
    {
        return [
            'derived_to' => ['required', Rule::exists('correspondencia.users', 'id')->where('active', 1)->whereNotIn('scas_user_id', \App\Correspondencia\Models\User::administratorAccountIds())->whereNotNull('office_id')->whereNull('deleted_at')],
            'type' => ['required', Rule::in(['official', 'copy'])],
            'action' => ['required', Rule::in(self::ACTIONS)],
            'instructions' => ['required', 'string', 'max:2000'],
            'urgent' => ['required', 'boolean'],
            'response_due_at' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'derived_to.required' => 'Seleccione a qué trabajador se derivará.',
            'derived_to.exists' => 'El receptor debe ser un trabajador activo.',
            'type.required' => 'Seleccione si la derivación es oficial o copia.',
            'action.required' => 'Seleccione la acción solicitada.',
            'instructions.required' => 'Escriba el proveído o instrucciones para el receptor.',
            'instructions.max' => 'El proveído no puede superar 2000 caracteres.',
            'response_due_at.after_or_equal' => 'La fecha máxima de respuesta no puede estar en el pasado.',
        ];
    }
}
