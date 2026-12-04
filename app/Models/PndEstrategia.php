<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PndEstrategia extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'pnd_estrategias';

    protected $fillable = [
        'estado',
        'pnd_politica_id',
        'codigo',
        'descripcion',
    ];

    public function politica(): BelongsTo
    {
        return $this->belongsTo(PndPolitica::class, 'pnd_politica_id');
    }
}
