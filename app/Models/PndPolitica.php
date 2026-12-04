<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class PndPolitica extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'pnd_politicas';

    protected $fillable = [
        'estado',
        'pnd_objetivo_id',
        'codigo',
        'nombre',
    ];

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'Activo')->whereHas('objetivo', fn ($objetivo) => $objetivo->disponibles());
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(PndObjetivo::class, 'pnd_objetivo_id');
    }

    public function estrategias(): HasMany
    {
        return $this->hasMany(PndEstrategia::class, 'pnd_politica_id');
    }
}
