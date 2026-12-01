<?php

namespace App\Correspondencia\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UpdateInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('correspondencia.access-admin') === true;
    }

    public function rules(): array
    {
        $institution = $this->route('institution');

        return [
            'name' => ['required', 'string', 'max:200', Rule::unique('correspondencia.institutions')->ignore($institution)],
            'full_acronym' => ['nullable', 'string', 'max:30'],
            'route_code' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('correspondencia.institutions')->ignore($institution)],
            'address' => ['nullable', 'string', 'max:300'],
            'phones' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(2048)],
            'remove_logo' => ['sometimes', 'boolean'],
            'active' => ['required', 'boolean'],
        ];
    }
}
