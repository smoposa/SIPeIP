<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class Auditoria extends Model
{
    protected $table = 'auditorias';

    // Los registros de auditoría no tienen fecha de modificación.
    public const UPDATED_AT = null;

    protected $fillable = [
        'usuario_id',
        'usuario_nombre',
        'rol_codigo',
        'rol_nombre',
        'entidad_id',
        'entidad_nombre',
        'usuario_entidad_id',
        'modulo',
        'accion',
        'recurso_tipo',
        'recurso_id',
        'descripcion',
        'valores_anteriores',
        'valores_nuevos',
        'resultado',
        'direccion_ip',
        'agente_usuario',
        'origen',
    ];

    /**
     * Conversión de tipos de atributos.
     */
    protected function casts(): array
    {
        return [
            'usuario_id' => 'integer',
            'entidad_id' => 'integer',
            'usuario_entidad_id' => 'integer',
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Proteger los registros contra modificaciones y eliminaciones.
     */
    protected static function booted(): void
    {
        static::updating(function (Auditoria $auditoria) {
            throw new LogicException(
                'Los registros de auditoría no pueden modificarse.'
            );
        });

        static::deleting(function (Auditoria $auditoria) {
            throw new LogicException(
                'Los registros de auditoría no pueden eliminarse.'
            );
        });
    }
}
