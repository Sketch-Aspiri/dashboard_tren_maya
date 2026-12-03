<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TemayinPreguntaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'pregunta' => ['required', 'string', 'max:1500'],
            'historial' => ['nullable', 'array', 'max:20'],
            'historial.*.role' => ['required_with:historial', 'in:user,assistant'],
            'historial.*.content' => ['required_with:historial', 'string', 'max:3000'],
        ];
    }
}
