<?php

namespace App\Correspondencia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExternalCorrespondenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('correspondencia.manage-external-correspondence') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'external_cite' => trim((string) $this->external_cite) ?: null,
            'sender_name' => trim((string) $this->sender_name),
            'sender_organization' => trim((string) $this->sender_organization),
            'origin' => trim((string) $this->origin),
            'reference' => trim((string) $this->reference),
        ]);
    }

    public function rules(): array
    {
        return [
            'document_type_id' => ['required', Rule::exists('correspondencia.document_types', 'id')->where('active', 1)->whereNull('deleted_at')],
            'recipient_user_id' => ['required', Rule::exists('correspondencia.users', 'id')->where('active', 1)->whereNotIn('scas_user_id', \App\Correspondencia\Models\User::administratorAccountIds())->whereNotNull('office_id')->whereNull('deleted_at')],
            'external_cite' => ['nullable', 'string', 'max:300'],
            'external_document_date' => ['nullable', 'date', 'before_or_equal:today'],
            'sender_name' => ['required', 'string', 'max:200'],
            'sender_job_title' => ['nullable', 'string', 'max:200'],
            'sender_organization' => ['required', 'string', 'max:250'],
            'origin' => ['required', 'string', 'max:250'],
            'sender_contact' => ['nullable', 'string', 'max:250'],
            'received_at' => ['required', 'date', 'before_or_equal:now'],
            'reference' => ['required', 'string', 'max:500'],
            'attachment_description' => ['nullable', 'string', 'max:500'],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'digital_files' => ['nullable', 'array', 'max:10'],
            'digital_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_name.required' => 'Registre el nombre del remitente externo.',
            'sender_organization.required' => 'Registre la institución, empresa o procedencia del remitente.',
            'origin.required' => 'Indique la procedencia de la correspondencia.',
            'received_at.required' => 'Indique la fecha y hora de recepción.',
            'received_at.before_or_equal' => 'La recepción no puede registrarse con una fecha futura.',
            'recipient_user_id.required' => 'Seleccione el destinatario interno.',
            'reference.required' => 'Registre la referencia del documento.',
            'digital_files.max' => 'Puede cargar hasta 10 respaldos por recepción.',
        ];
    }
}
