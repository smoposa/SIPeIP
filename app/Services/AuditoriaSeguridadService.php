<?php

namespace App\Services;

use App\Models\User;

class AuditoriaSeguridadService
{
    public function __construct(
        private readonly AuditoriaService $auditoriaService
    ) {
    }

    /** Registrar un evento sin guardar credenciales ni datos del formulario. */
    public function registrar(
        string $accion,
        string $descripcion,
        string $resultado = 'Exitoso',
        ?User $actor = null,
        ?User $cuenta = null
    ): void {
        $cuenta = $cuenta ?? $actor;

        $this->auditoriaService->registrar(
            modulo: 'seguridad',
            accion: $accion,
            descripcion: $descripcion,
            usuario: $actor,
            entidadId: $cuenta?->entidad_id,
            recursoTipo: $cuenta ? 'Usuario' : null,
            recursoId: $cuenta?->id,
            resultado: $resultado
        );
    }
}
