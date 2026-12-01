<?php

namespace App\Models;

use App\Services\Mantenimiento\Catalogo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Reporte de falla de un equipo: abierto → en proceso → por confirmar (la estación dice que ya se atendió) →
 * atendido (lo confirma la Zona, que también puede reabrirlo). No se borran.
 */
class MantenimientoReporte extends Model
{
    use LogsActivity;

    public const EXTRA_URGENTE = 'extra_urgente';

    public const URGENTE = 'urgente';

    public const ORDINARIO = 'ordinario';

    /** @var array<string, string> En orden de atención. */
    public const PRIORIDADES = [
        self::EXTRA_URGENTE => 'Extra urgente',
        self::URGENTE => 'Urgente',
        self::ORDINARIO => 'Ordinario',
    ];

    public const CHIPS_PRIORIDAD = [
        self::EXTRA_URGENTE => 'ins-chip-error',
        self::URGENTE => 'ins-chip-alerta',
        self::ORDINARIO => 'ins-chip-neutro',
    ];

    public const ABIERTO = 'abierto';

    public const EN_PROCESO = 'en_proceso';

    public const POR_CONFIRMAR = 'por_confirmar';

    public const ATENDIDO = 'atendido';

    /** @var array<string, string> */
    public const ESTADOS = [
        self::ABIERTO => 'Abierto',
        self::EN_PROCESO => 'En proceso',
        self::POR_CONFIRMAR => 'Por confirmar',
        self::ATENDIDO => 'Atendido',
    ];

    public const CHIPS_ESTADO = [
        self::ABIERTO => 'ins-chip-info',
        self::EN_PROCESO => 'ins-chip-morado',
        self::POR_CONFIRMAR => 'ins-chip-alerta',
        self::ATENDIDO => 'ins-chip-ok',
    ];

    protected $table = 'mantenimiento_reportes';

    /** @var list<string> */
    protected $fillable = [
        'estacion_id', 'equipo', 'anomalia', 'area', 'requerimiento', 'objetivo', 'prioridad', 'estado',
        'reportado_por', 'cerrado_por', 'cerrado_at', 'tickets_enviado_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cerrado_at' => 'datetime', 'tickets_enviado_at' => 'datetime'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly($this->fillable)->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('mantenimiento');
    }

    public function estaAbierto(): bool
    {
        return $this->estado !== self::ATENDIDO;
    }

    public function nombreEquipo(): string
    {
        return Catalogo::nombre($this->equipo);
    }

    /** @return BelongsTo<Estacion, $this> */
    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reportadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reportado_por');
    }

    /** @return HasMany<MantenimientoAvance, $this> */
    public function avances(): HasMany
    {
        return $this->hasMany(MantenimientoAvance::class, 'reporte_id')->orderBy('id');
    }

    /** @return HasMany<MantenimientoEvidencia, $this> */
    public function evidencias(): HasMany
    {
        return $this->hasMany(MantenimientoEvidencia::class, 'reporte_id')->orderBy('id');
    }

    /** @return MorphMany<EcosistemaVinculo, $this> */
    public function vinculosTickets(): MorphMany
    {
        return $this->morphMany(EcosistemaVinculo::class, 'vinculable')->orderBy('id');
    }
}
