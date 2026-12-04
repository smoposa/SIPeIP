<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PndMeta extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'pnd_metas';

    protected $fillable = [
        'estado',
        'pnd_objetivo_id',
        'numero',
        'descripcion',
    ];

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(PndObjetivo::class, 'pnd_objetivo_id');
    }
}
