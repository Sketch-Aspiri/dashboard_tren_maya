<?php

namespace App\Http\Requests;

use App\Models\Estacion;
use App\Models\MantenimientoEstado;
use App\Models\MantenimientoReporte;
use App\Services\Mantenimiento\Catalogo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta de un reporte de falla. La estación nunca viene del formulario: es la propia de la cuenta. */
class GuardarReporteMantenimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', MantenimientoReporte::class) === true;
    }

    public function estacion(): Estacion
    {
        return Estacion::query()->findOrFail($this->user()->estacionPropiaId());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'equipo' => ['required', Rule::in(Catalogo::capturables())],
            'estatus_equipo' => ['required', Rule::in([MantenimientoEstado::OPERATIVO, MantenimientoEstado::CON_FALLAS, MantenimientoEstado::FUERA_SERVICIO])],
            'anomalia' => ['required', 'string', 'max:3000'],
            'area' => ['required', 'string', 'max:160'],
            'requerimiento' => ['required', 'string', 'max:3000'],
            'objetivo' => ['required', 'string', 'max:2000'],
            'prioridad' => ['required', Rule::in(array_keys(MantenimientoReporte::PRIORIDADES))],
            'fotos' => ['nullable', 'array', 'max:'.(int) config('mantenimiento.max_evidencias')],
            'fotos.*' => ['file', 'extensions:jpg,jpeg,png', 'mimes:jpg,jpeg,png', 'max:'.(int) config('mantenimiento.evidencia_kb')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'estatus_equipo' => __('estatus del equipo'), 'anomalia' => __('anomalía'), 'area' => __('área'),
            'requerimiento' => __('requerimiento'), 'objetivo' => __('objetivo'), 'fotos.*' => __('foto'),
        ];
    }
}
