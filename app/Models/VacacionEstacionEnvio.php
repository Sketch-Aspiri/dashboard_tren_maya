<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Envío de la selección de una estación: abierta → en Edificio → visto bueno, o devuelta al jefe. */
class VacacionEstacionEnvio extends Model
{
    public const ABIERTA = 'abierta';

    public const EN_EDIFICIO = 'en_edificio';

    public const DEVUELTA = 'devuelta';

    public const VISTO_BUENO = 'visto_bueno';

    protected $table = 'vacacion_estacion_envios';

    /** @var list<string> */
    protected $fillable = [
        'anio', 'estacion_id', 'estado', 'enviada_por', 'enviada_at', 'resuelta_por', 'resuelta_at', 'comentario',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['enviada_at' => 'datetime', 'resuelta_at' => 'datetime'];
    }

    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }

    public function enviadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enviada_por');
    }

    public function resueltaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelta_por');
    }

    /** El jefe todavía puede cargar y la persona puede corregir. */
    public function abierta(): bool
    {
        return in_array($this->estado, [self::ABIERTA, self::DEVUELTA], true);
    }
}
