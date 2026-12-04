<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indicador extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'indicadores';

    protected $fillable = [
        'meta_id',
        'codigo',
        'nombre',
        'tipo',
        'formula',
        'unidad_medida',
        'frecuencia',
        'responsable_id',
        'estado',
        'usuario_id',
    ];

    public function meta(): BelongsTo
    {
        return $this->belongsTo(Meta::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function avances(): HasMany
    {
        return $this->hasMany(Avance::class);
    }
}
