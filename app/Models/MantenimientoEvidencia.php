<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de un reporte de falla (disco privado). */
class MantenimientoEvidencia extends Model
{
    protected $table = 'mantenimiento_evidencias';

    /** @var list<string> */
    protected $fillable = ['reporte_id', 'ruta', 'nombre', 'pie', 'capturo_id'];

    /** @return BelongsTo<MantenimientoReporte, $this> */
    public function reporte(): BelongsTo
    {
        return $this->belongsTo(MantenimientoReporte::class, 'reporte_id');
    }
}
