<?php

namespace App\Http\Requests;

use App\Models\VacacionPeriodo;
use Illuminate\Foundation\Http\FormRequest;

/** Semana de vacaciones a consultar o generar: cualquier día que caiga en ella. */
class SemanaVacacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'gestionar' : 'viewAny', VacacionPeriodo::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['semana' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01']];
    }
}
