<?php

namespace App\Http\Requests;

use App\Models\VacacionPlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Edificio da el visto bueno a la estación o la devuelve. Devolver exige comentario. */
class ResolverEstacionVacacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('vistoBueno', VacacionPlan::class) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['comentario' => [$this->routeIs('vacaciones.seleccion.devolver') ? 'required' : 'nullable', 'string', 'max:500']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['comentario.required' => __('Escribe qué debe corregir el jefe de estación.')];
    }
}
