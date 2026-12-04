<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditoriaSeguridadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function update(Request $request, AuditoriaSeguridadService $auditoria): RedirectResponse
    {
        $usuario = $request->user();

        try {
            $validated = $request->validateWithBag('updatePassword', [
                'current_password' => ['required', 'current_password'],
                'password' => ['required', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $exception) {
            $auditoria->registrar('cambiar_password', 'Cambio de contraseña rechazado por validación.', 'Fallido', $usuario);
            throw $exception;
        }

        DB::transaction(function () use ($usuario, $validated, $auditoria) {
            $usuario->update(['password' => Hash::make($validated['password'])]);

            $auditoria->registrar('cambiar_password', 'El usuario actualizó su contraseña personal.', actor: $usuario);
        });

        return back()->with('status', 'password-updated');
    }
}
