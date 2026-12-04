<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'sectores';

    protected $fillable = [
        'macrosector_id',
        'nombre',
        'estado',
    ];

    public function macrosector(): BelongsTo
    {
        return $this->belongsTo(Macrosector::class, 'macrosector_id');
    }

    public function subsectores(): HasMany
    {
        return $this->hasMany(Subsector::class, 'sector_id');
    }
}
