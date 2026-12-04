<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditoriaSeguridadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConfirmablePasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    public function store(Request $request, AuditoriaSeguridadService $auditoria): RedirectResponse
    {
        if (!is_string($request->input('password')) || !Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            $auditoria->registrar('confirmar_password', 'Confirmación de contraseña rechazada.', 'Fallido', $request->user());

            throw ValidationException::withMessages(['password' => __('auth.password')]);
        }

        $auditoria->registrar('confirmar_password', 'Confirmación de contraseña correcta.', actor: $request->user());
        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
