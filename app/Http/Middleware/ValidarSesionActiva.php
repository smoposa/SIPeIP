<?php

namespace App\Http\Middleware;

use App\Services\AuditoriaSeguridadService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ValidarSesionActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $usuario = Auth::user()->loadMissing(['rol', 'entidad']);

        if ($usuario->estado !== 'Activo') {
            return $this->cerrarSesion($request,
                'Su usuario se encuentra deshabilitado. Comuníquese con el administrador del sistema.',
                'Cierre obligatorio: usuario deshabilitado.');
        }

        if (!$usuario->rol || $usuario->rol->estado !== 'Activo') {
            return $this->cerrarSesion($request,
                'El rol asignado a su usuario se encuentra deshabilitado. Comuníquese con el administrador del sistema.',
                'Cierre obligatorio: rol inválido o deshabilitado.');
        }

        $esAdministradorGlobal = in_array($usuario->rol->codigo, ['ADMIN_GLOBAL', 'ADMIN_SISTEMA'], true);

        if (!$esAdministradorGlobal && (!$usuario->entidad || $usuario->entidad->estado !== 'Activo')) {
            return $this->cerrarSesion($request,
                'La institución asociada a su usuario se encuentra deshabilitada. Comuníquese con el administrador del sistema.',
                'Cierre obligatorio: institución no activa.');
        }

        return $next($request);
    }

    private function cerrarSesion(Request $request, string $mensaje, string $descripcion): Response
    {
        $usuario = Auth::user();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        app(AuditoriaSeguridadService::class)->registrar('logout_forzado', $descripcion, actor: $usuario);

        return redirect()->route('login')->withErrors(['email' => $mensaje]);
    }
}
