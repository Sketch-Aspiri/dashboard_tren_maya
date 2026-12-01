<?php

namespace App\Http\Requests;

use App\Models\MantenimientoEstado;
use App\Services\Mantenimiento\Catalogo;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Cantidad y estatus de los equipos de un grupo en una estación. */
class GuardarEstadosMantenimientoRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('capturar', [MantenimientoEstado::class, $this->route('estacion')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $equipos = Catalogo::capturables((string) $this->route('grupo'));

        return [
            'equipos' => ['required', 'array:'.implode(',', $equipos)],
            'equipos.*.estatus' => ['required', Rule::in(array_keys(MantenimientoEstado::ETIQUETAS))],
            'equipos.*.cantidad' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['equipos.*.estatus' => __('estatus'), 'equipos.*.cantidad' => __('cantidad')];
    }
}
