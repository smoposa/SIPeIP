<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditoriaSeguridadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, AuditoriaSeguridadService $auditoria): RedirectResponse
    {
        try {
            $request->validate(['email' => ['required', 'email']]);
        } catch (ValidationException $exception) {
            $auditoria->registrar('solicitar_recuperacion', 'Solicitud de recuperación con datos inválidos.', 'Fallido');
            throw $exception;
        }

        $cuenta = User::where('email', $request->input('email'))->first();

        $status = Password::sendResetLink($request->only('email'));
        $exitoso = $status == Password::RESET_LINK_SENT;

        $auditoria->registrar(
            accion: 'solicitar_recuperacion',
            descripcion: $exitoso ? 'Solicitud de recuperación aceptada por el sistema.' : 'Solicitud de recuperación no aceptada.',
            resultado: $exitoso ? 'Exitoso' : 'Fallido',
            cuenta: $cuenta
        );

        return $exitoso
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
