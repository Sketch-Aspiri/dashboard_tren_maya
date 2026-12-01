<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Foto de un reporte de falla (imagen). */
class GuardarEvidenciaMantenimientoRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('seguir', $this->route('reporte'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'foto' => ['required', 'file', 'extensions:jpg,jpeg,png', 'mimes:jpg,jpeg,png', 'max:'.(int) config('mantenimiento.evidencia_kb')],
            'pie' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => __('Adjunta una foto (JPG o PNG).'),
            'foto.max' => __('La foto pesa demasiado (máximo :kb MB).', ['kb' => (int) config('mantenimiento.evidencia_kb') / 1024]),
        ];
    }
}
