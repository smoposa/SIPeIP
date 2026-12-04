<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaService;

abstract class Controller
{
    /** Verifica si el usuario tiene permiso para realizar una acción. */
    protected function autorizar(string $modulo, string $accion = 'ver'): void
    {
        if (!puedeHacer($modulo, $accion)) {
            $usuario = auth()->user();
            app(AuditoriaService::class)->registrar(
                modulo: 'seguridad',
                accion: 'acceso_denegado',
                descripcion: 'Acción no autorizada en un módulo.',
                usuario: $usuario,
                entidadId: $usuario?->entidad_id,
                recursoTipo: 'Modulo',
                recursoId: $modulo,
                valoresNuevos: ['accion_solicitada' => $accion],
                resultado: 'Denegado',
                camposPermitidos: ['accion_solicitada']
            );
            abort(403, 'No tiene permisos para realizar esta acción.');
        }
    }
}
