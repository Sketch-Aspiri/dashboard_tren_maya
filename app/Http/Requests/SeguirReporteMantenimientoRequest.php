<?php

namespace App\Http\Requests;

use App\Models\MantenimientoReporte;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Avance de un reporte, con cambio opcional de estado o de prioridad. */
class SeguirReporteMantenimientoRequest extends FormRequest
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
            'texto' => ['nullable', 'string', 'max:2000'],
            'estado' => ['nullable', Rule::in(array_keys(MantenimientoReporte::ESTADOS))],
            'prioridad' => ['nullable', Rule::in(array_keys(MantenimientoReporte::PRIORIDADES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['texto' => __('avance')];
    }
}
