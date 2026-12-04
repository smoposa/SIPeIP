<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PndEje extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'pnd_ejes';

    protected $fillable = [
        'estado',
        'pnd_id',
        'numero',
        'nombre',
        'descripcion',
    ];

    public function pnd(): BelongsTo
    {
        return $this->belongsTo(Pnd::class, 'pnd_id');
    }

    public function objetivos(): HasMany
    {
        return $this->hasMany(PndObjetivo::class, 'pnd_eje_id');
    }
}
