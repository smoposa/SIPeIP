<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class OdsMeta extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'ods_metas';

    protected $fillable = [
        'ods_id',
        'codigo',
        'nombre',
        'descripcion',
        'estado',
    ];

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'Activo')->whereHas('ods', fn ($ods) => $ods->disponibles());
    }

    public function ods(): BelongsTo
    {
        return $this->belongsTo(Ods::class);
    }
}
