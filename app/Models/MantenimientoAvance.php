<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nota de seguimiento de un reporte; guarda también el cambio de estado o de prioridad que la acompañó. */
class MantenimientoAvance extends Model
{
    protected $table = 'mantenimiento_avances';

    /** @var list<string> */
    protected $fillable = ['reporte_id', 'user_id', 'texto', 'estado', 'prioridad'];

    /** @return BelongsTo<User, $this> */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
