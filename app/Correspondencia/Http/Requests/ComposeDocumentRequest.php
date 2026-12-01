<?php

namespace App\Correspondencia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ComposeDocumentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    protected function prepareForValidation(): void
    {
        $this->merge(['create_route' => $this->boolean('create_route')]);
    }

    public function rules(): array
    {
        return [
            'content_html' => ['required', 'string', 'max:2000000'],
            'create_route' => ['required', 'boolean'],
            'digital_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
        ];
    }
}
