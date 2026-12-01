<?php

namespace App\Correspondencia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentFileRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array { return ['digital_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360']]; }
}
