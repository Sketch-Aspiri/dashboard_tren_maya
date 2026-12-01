<?php

namespace App\Http\Requests;

use App\Models\VacacionPlan;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** El jefe de estación elige los periodos de una persona de su estación. */
class CargarSeleccionVacacionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('cargar', [VacacionPlan::class, $this->route('empleado')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'periodos' => ['present', 'array:1,2,3,4'],
            'periodos.*' => ['nullable', 'integer'],
        ];
    }
}
