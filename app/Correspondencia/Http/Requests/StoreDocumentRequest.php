<?php

namespace App\Correspondencia\Http\Requests;

use App\Correspondencia\Models\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'recipient_name' => trim((string) $this->recipient_name),
            'reference' => trim((string) $this->reference),
            'own_cite' => trim((string) $this->own_cite),
        ]);
    }

    public function rules(): array
    {
        $type = DocumentType::find($this->integer('document_type_id'));
        $typeRules = ['required', Rule::exists('correspondencia.document_types', 'id')->where('active', 1)->whereNull('deleted_at')];
        if (! $this->user()?->is_admin) {
            $typeRules[] = Rule::exists('correspondencia.document_type_user', 'document_type_id')->where('user_id', $this->user()->id);
        }

        return [
            'document_type_id' => $typeRules,
            'document_date' => ['required', 'date', 'before_or_equal:today'],
            'own_cite' => [$type?->has_own_cite ? 'required' : 'nullable', 'string', 'max:300', 'unique:correspondencia.documents,cite'],
            'recipient_user_id' => ['required', Rule::notIn([$this->user()->id]), Rule::exists('correspondencia.users', 'id')->where('active', 1)->whereNotIn('scas_user_id', \App\Correspondencia\Models\User::administratorAccountIds())->whereNull('deleted_at')],
            'via_user_id' => ['nullable', 'required_with:via2_user_id', Rule::exists('correspondencia.users', 'id')->where('active', 1)->whereNotIn('scas_user_id', \App\Correspondencia\Models\User::administratorAccountIds())->whereNull('deleted_at'), 'different:recipient_user_id'],
            'via2_user_id' => ['nullable', Rule::exists('correspondencia.users', 'id')->where('active', 1)->whereNotIn('scas_user_id', \App\Correspondencia\Models\User::administratorAccountIds())->whereNull('deleted_at'), 'different:recipient_user_id', 'different:via_user_id'],
            'reference' => ['required', 'string', 'max:500'],
            'attachment_description' => ['nullable', 'string', 'max:500'],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'copy_to' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'response_derivation_id' => ['nullable', 'integer', 'exists:correspondencia.document_derivations,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'document_type_id.required' => 'Seleccione el tipo de documento.',
            'document_type_id.exists' => 'No tiene autorización para crear el tipo de documento seleccionado.',
            'document_date.required' => 'Indique la fecha del documento.',
            'document_date.before_or_equal' => 'La fecha del documento no puede ser futura.',
            'own_cite.required' => 'Ingrese el CITE propio de este documento.',
            'own_cite.unique' => 'El CITE ingresado ya está registrado.',
            'recipient_user_id.required' => 'Seleccione un destinatario.',
            'recipient_user_id.not_in' => 'El destinatario no puede ser el mismo usuario que crea el documento.',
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

    public function attributes(): array
    {
        return ['recipient_user_id' => 'destinatario', 'via_user_id' => 'vía', 'via2_user_id' => 'segunda vía'];
    }
}
