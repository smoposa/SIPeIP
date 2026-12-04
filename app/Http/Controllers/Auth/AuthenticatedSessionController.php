<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditoriaSeguridadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuditoriaSeguridadService $auditoria): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        try {
            $auditoria->registrar('login', 'Inicio de sesión correcto.', actor: $request->user());
        } catch (\Throwable $exception) {
            // No dejar una sesión autenticada si no pudo registrarse el ingreso.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw $exception;
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request, AuditoriaSeguridadService $auditoria): RedirectResponse
    {
        $usuario = $request->user();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $auditoria->registrar('logout', 'Cierre voluntario de sesión.', actor: $usuario);

        return redirect('/');
    }
}
