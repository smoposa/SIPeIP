<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditoriaSeguridadService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    public function store(Request $request, AuditoriaSeguridadService $auditoria): RedirectResponse
    {
        try {
            $request->validate([
                'token' => ['required'],
                'email' => ['required', 'email'],
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
            ]);
        } catch (ValidationException $exception) {
            $auditoria->registrar('restablecer_password', 'Restablecimiento rechazado por validación.', 'Fallido');
            throw $exception;
        }

        $status = DB::transaction(function () use ($request, $auditoria) {
            return Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user) use ($request, $auditoria) {
                    $user->forceFill([
                        'password' => Hash::make($request->password),
                        'remember_token' => Str::random(60),
                    ])->save();

                    $auditoria->registrar(
                        accion: 'restablecer_password',
                        descripcion: 'Contraseña restablecida mediante recuperación válida.',
                        actor: $user
                    );

                    event(new PasswordReset($user));
                }
            );
        });

        if ($status == Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __($status));
        }

        $auditoria->registrar(
            accion: 'restablecer_password',
            descripcion: 'Restablecimiento de contraseña no autorizado.',
            resultado: 'Fallido',
            cuenta: User::where('email', $request->input('email'))->first()
        );

        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
