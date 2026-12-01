<?php

namespace App\Correspondencia\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOfficeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('correspondencia.access-admin') === true;
    }

    public function rules(): array
    {
        $institution = $this->route('institution');
        $office = $this->route('office');

        return [
            'name' => ['required', 'string', 'max:180'],
            'acronym' => ['nullable', 'string', 'max:30'],
            'document_code' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('correspondencia.offices')->where('institution_id', $institution->id)->ignore($office)],
            'document_header' => ['nullable', 'string', 'max:200'],
            'parent_id' => ['nullable', 'integer', 'exists:correspondencia.offices,id'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'active' => ['required', 'boolean'],
        ];
    }
}
