<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePrestamoRequest extends StorePrestamoRequest
{
    public function rules(): array
    {
        // Los préstamos históricos conservan su referencia legacy al editarse.
        return array_replace(parent::rules(), ['asiento' => ['required', 'string']]);
    }
}
