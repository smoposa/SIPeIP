<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AuditoriaSeguridadService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /** Registrar solicitudes rechazadas por validación. */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        app(AuditoriaSeguridadService::class)->registrar(
            'login_fallido',
            'Solicitud de inicio de sesión con datos inválidos.',
            'Fallido'
        );

        parent::failedValidation($validator);
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $usuario = User::with(['rol', 'entidad'])
            ->where('email', $this->input('email'))->first();

        if (!$usuario || !Hash::check($this->input('password'), $usuario->password)) {
            $this->rechazar(
                $usuario,
                'login_fallido',
                'Intento de acceso con credenciales incorrectas.',
                trans('auth.failed'),
                'Fallido'
            );
        }

        if ($usuario->estado !== 'Activo') {
            $this->rechazar(
                $usuario,
                'login_usuario_inactivo',
                'Intento de acceso a una cuenta deshabilitada.',
                'Su usuario se encuentra deshabilitado. Comuníquese con el administrador del sistema.'
            );
        }

        if (!$usuario->rol || $usuario->rol->estado !== 'Activo') {
            $this->rechazar(
                $usuario,
                'login_rol_inactivo',
                'Intento de acceso con un rol inválido o deshabilitado.',
                'El rol asignado a su usuario se encuentra deshabilitado. Comuníquese con el administrador del sistema.'
            );
        }

        $esAdministradorGlobal = in_array(
            $usuario->rol->codigo,
            ['ADMIN_GLOBAL', 'ADMIN_SISTEMA'],
            true
        );

        if (!$esAdministradorGlobal && (!$usuario->entidad || $usuario->entidad->estado !== 'Activo')) {
            $this->rechazar(
                $usuario,
                'login_entidad_inactiva',
                'Intento de acceso sin una institución activa.',
                'La institución asociada a su usuario se encuentra deshabilitada. Comuníquese con el administrador del sistema.'
            );
        }

        Auth::login($usuario, $this->boolean('remember'));
        RateLimiter::clear($this->throttleKey());
    }

    private function rechazar(
        ?User $usuario,
        string $accion,
        string $descripcion,
        string $mensaje,
        string $resultado = 'Denegado'
    ): never {
        RateLimiter::hit($this->throttleKey());

        // La cuenta solicitada no es necesariamente el autor del intento.
        app(AuditoriaSeguridadService::class)->registrar(
            accion: $accion,
            descripcion: $descripcion,
            resultado: $resultado,
            cuenta: $usuario
        );

        throw ValidationException::withMessages(['email' => $mensaje]);
    }

    public function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $usuario = User::where('email', $this->input('email'))->first();

        app(AuditoriaSeguridadService::class)->registrar(
            accion: 'login_bloqueado',
            descripcion: 'Acceso bloqueado temporalmente por múltiples intentos.',
            resultado: 'Denegado',
            cuenta: $usuario
        );

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email').'|'.$this->ip()));
    }
}
