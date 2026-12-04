<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subsector extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'subsectores';

    protected $fillable = [
        'sector_id',
        'codigo',
        'nombre',
        'nivel_gobierno',
        'estado',
    ];

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'sector_id');
    }
}
