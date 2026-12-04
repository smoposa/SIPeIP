<?php

namespace App\Http\Middleware;

use App\Services\AuditoriaSeguridadService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $modulo): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $rol = auth()->user()->rol;

        if (!$rol || $rol->estado !== 'Activo') {
            app(AuditoriaSeguridadService::class)->registrar(
                'acceso_denegado',
                'Acceso rechazado por rol inválido al módulo: '.$modulo,
                'Denegado',
                $request->user()
            );
            abort(403, 'El usuario no tiene un rol válido asignado.');
        }

        if (!puedeVer($modulo)) {
            app(AuditoriaSeguridadService::class)->registrar(
                'acceso_denegado',
                'Acceso rechazado por falta de permiso al módulo: '.$modulo,
                'Denegado',
                $request->user()
            );
            abort(403, 'No tiene permisos para acceder a este módulo.');
        }

        return $next($request);
    }
}
