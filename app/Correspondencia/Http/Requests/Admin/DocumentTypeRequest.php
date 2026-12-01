<?php

namespace App\Correspondencia\Http\Requests\Admin;

use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Rules\ValidCitePattern;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('correspondencia.manage-document-types');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['abbreviation' => mb_strtoupper(trim((string) $this->abbreviation)), 'has_own_cite' => $this->boolean('has_own_cite'), 'uses_routes' => $this->boolean('uses_routes'), 'active' => $this->boolean('active')]);
    }

    public function rules(): array
    {
        /** @var DocumentType|null $documentType */
        $documentType = $this->route('document_type');

        return [
            'name' => ['required', 'string', 'max:120'],
            'plural_name' => ['required', 'string', 'max:140'],
            'abbreviation' => ['required', 'string', 'max:15', 'regex:/^[A-Z0-9-]+$/'],
            'slug' => ['required', 'string', 'max:120',  Rule::unique('correspondencia.document_types')->ignore($documentType)],
            'cite_pattern' => ['nullable', 'required_unless:has_own_cite,true', 'string', 'max:300', new ValidCitePattern],
            'has_own_cite' => ['required', 'boolean'],
            'uses_routes' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
            'template' => ['nullable', 'file', 'mimes:docx', 'max:10240'],
            'route_template' => [Rule::requiredIf($this->boolean('uses_routes') && ! $documentType?->route_template_path), 'nullable', 'file', 'mimes:docx', 'max:10240'],
            'remove_template' => ['nullable', 'boolean'],
            'remove_route_template' => ['nullable', 'boolean'],
            'active' => ['required', 'boolean'],
        ];
    }
}
