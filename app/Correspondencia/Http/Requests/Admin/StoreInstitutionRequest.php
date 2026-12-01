<?php

namespace App\Correspondencia\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('correspondencia.access-admin') === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200', 'unique:correspondencia.institutions,name'],
            'full_acronym' => ['nullable', 'string', 'max:30'],
            'route_code' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z0-9]+$/', 'unique:correspondencia.institutions,route_code'],
            'address' => ['nullable', 'string', 'max:300'],
            'phones' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(2048)],
            'active' => ['required', 'boolean'],
        ];
    }
}
