<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cantidad y estatus de un equipo del catálogo en una estación. Sin renglón = sin capturar. */
class MantenimientoEstado extends Model
{
    public const SIN_DATO = 'sin_dato';

    public const OPERATIVO = 'operativo';

    public const CON_FALLAS = 'con_fallas';

    public const FUERA_SERVICIO = 'fuera_servicio';

    public const NO_APLICA = 'no_aplica';

    /** @var array<string, string> */
    public const ETIQUETAS = [
        self::SIN_DATO => 'Sin capturar',
        self::OPERATIVO => 'Operativo',
        self::CON_FALLAS => 'Operativo con fallas',
        self::FUERA_SERVICIO => 'Fuera de servicio',
        self::NO_APLICA => 'No aplica',
    ];

    /** Texto corto para la matriz. */
    public const CORTAS = [
        self::SIN_DATO => '—',
        self::OPERATIVO => 'OK',
        self::CON_FALLAS => 'Fallas',
        self::FUERA_SERVICIO => 'Fuera',
        self::NO_APLICA => 'N/A',
    ];

    public const CHIPS = [
        self::SIN_DATO => 'ins-chip-neutro',
        self::OPERATIVO => 'ins-chip-ok',
        self::CON_FALLAS => 'ins-chip-alerta',
        self::FUERA_SERVICIO => 'ins-chip-error',
        self::NO_APLICA => 'ins-chip-neutro',
    ];

    protected $table = 'mantenimiento_estados';

    /** @var list<string> */
    protected $fillable = ['estacion_id', 'equipo', 'estatus', 'cantidad', 'actualizado_por'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cantidad' => 'integer'];
    }

    /** @return BelongsTo<Estacion, $this> */
    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }
}
