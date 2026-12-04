<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Ods extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'ods';

    protected $fillable = [
        'agenda_id',
        'codigo',
        'nombre',
        'descripcion',
        'estado',
    ];

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'Activo')->whereHas('agenda', fn ($agenda) => $agenda->where('estado', 'Activo'));
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(AgendaOds::class, 'agenda_id');
    }

    public function objetivos(): HasMany
    {
        return $this->hasMany(Objetivo::class);
    }

    public function metas(): HasMany
    {
        return $this->hasMany(OdsMeta::class);
    }
}
