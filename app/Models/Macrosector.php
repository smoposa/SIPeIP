<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Macrosector extends ModeloAuditablePlanificacion
{
    use HasFactory;

    protected $table = 'macrosectores';

    protected $fillable = [
        'nombre',
        'estado',
    ];

    public function sectores(): HasMany
    {
        return $this->hasMany(Sector::class, 'macrosector_id');
    }
}
