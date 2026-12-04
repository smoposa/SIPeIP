<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class PndObjetivo extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'pnd_objetivos';

    protected $fillable = [
        'estado',
        'pnd_eje_id',
        'numero',
        'nombre',
        'descripcion',
    ];

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'Activo')->whereHas('eje', fn ($eje) => $eje->where('estado', 'Activo')->whereHas('pnd', fn ($pnd) => $pnd->where('estado', 'Activo')));
    }

    public function eje(): BelongsTo
    {
        return $this->belongsTo(PndEje::class, 'pnd_eje_id');
    }

    public function politicas(): HasMany
    {
        return $this->hasMany(PndPolitica::class, 'pnd_objetivo_id');
    }

    public function metas(): HasMany
    {
        return $this->hasMany(PndMeta::class, 'pnd_objetivo_id');
    }
}
