<?php

namespace App\Http\Requests;

use App\Models\MantenimientoReporte;
use App\Services\Mantenimiento\Catalogo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros de la matriz y de la lista de reportes (la autorización la hace cada controlador). */
class ConsultarMantenimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'estacion' => ['nullable', 'integer', 'exists:estaciones,id'],
            'equipo' => ['nullable', Rule::in(Catalogo::capturables())],
            'grupo' => ['nullable', Rule::in(array_keys(Catalogo::grupos()))],
            'coordinacion' => ['nullable', Rule::in((array) config('mantenimiento.coordinaciones'))],
            'prioridad' => ['nullable', Rule::in(array_keys(MantenimientoReporte::PRIORIDADES))],
            'estado' => ['nullable', Rule::in(['abiertos', 'todos', ...array_keys(MantenimientoReporte::ESTADOS)])],
        ];
    }
}
