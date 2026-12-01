<?php

namespace App\Correspondencia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentMetadataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        return $this->user() && ($this->user()->is_admin || $document?->created_by === $this->user()->id);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reference' => trim((string) $this->reference)]);
    }

    public function rules(): array
    {
        $worker = fn () => Rule::exists('correspondencia.users', 'id')->where('active', 1)->whereNotIn('scas_user_id', \App\Correspondencia\Models\User::administratorAccountIds())->whereNull('deleted_at');
        return [
            'recipient_user_id' => ['required', $worker()],
            'via_user_id' => ['nullable', 'required_with:via2_user_id', $worker(), 'different:recipient_user_id'],
            'via2_user_id' => ['nullable', $worker(), 'different:recipient_user_id', 'different:via_user_id'],
            'reference' => ['required', 'string', 'max:500'],
            'attachment_description' => ['nullable', 'string', 'max:500'],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'copy_to' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_user_id.required' => 'Seleccione un destinatario.',
            'recipient_user_id.exists' => 'El destinatario debe ser un trabajador activo y no administrador.',
            'via_user_id.required_with' => 'Seleccione primero la vía principal.',
            'via_user_id.exists' => 'La vía debe ser un trabajador activo y no administrador.',
            'via_user_id.different' => 'La vía no puede ser la misma persona que el destinatario.',
            'via2_user_id.exists' => 'La segunda vía debe ser un trabajador activo y no administrador.',
            'via2_user_id.different' => 'La segunda vía debe ser diferente del destinatario y de la vía principal.',
            'reference.required' => 'Escriba la referencia del documento.',
            'page_count.min' => 'El número de hojas debe ser mayor a cero.',
        ];
    }
}
