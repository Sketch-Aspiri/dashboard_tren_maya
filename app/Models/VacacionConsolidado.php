<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Libro semanal (lunes a domingo) de quién sale y quién entra de vacaciones, ya generado y guardado.
 */
class VacacionConsolidado extends Model
{
    protected $table = 'vacacion_consolidados';

    /**
     * @var list<string>
     */
    protected $fillable = ['semana_inicio', 'ruta', 'nombre', 'salen', 'entran', 'personas', 'generado_por'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['semana_inicio' => 'date'];
    }

    public function generadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generado_por');
    }
}
