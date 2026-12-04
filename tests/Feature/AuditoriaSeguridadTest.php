<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuditoriaSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function verificar(string $accion, string $resultado, ?User $actor = null, ?User $cuenta = null): void
    {
        $cuenta = $cuenta ?? $actor;

        $this->assertDatabaseHas('auditorias', [
            'modulo' => 'seguridad',
            'accion' => $accion,
            'resultado' => $resultado,
            'usuario_id' => $actor?->id,
            'entidad_id' => $cuenta?->entidad_id,
            'recurso_id' => $cuenta ? (string) $cuenta->id : null,
        ]);
    }

    private function ingresar(User $user, string $password = 'password')
    {
        return $this->post('/login', ['email' => $user->email, 'password' => $password]);
    }

    public function test_registra_inicio_de_sesion(): void
    {
        $user = User::factory()->create();
        $this->ingresar($user)->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->verificar('login', 'Exitoso', $user);
        $this->assertDatabaseCount('auditorias', 1);
    }

    public function test_registra_cierre_de_sesion(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->verificar('logout', 'Exitoso', $user);
    }

    public function test_registra_password_incorrecto_sin_atribuir_autoria(): void
    {
        $user = User::factory()->create();
        $this->ingresar($user, 'clave-incorrecta')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->verificar('login_fallido', 'Fallido', cuenta: $user);
        $this->assertDatabaseCount('auditorias', 1);
    }

    public function test_registra_cuenta_inexistente(): void
    {
        $this->post('/login', ['email' => 'no-existe@example.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->verificar('login_fallido', 'Fallido');
    }

    public function test_registra_login_con_datos_invalidos(): void
    {
        $this->post('/login', ['email' => 'incorrecto'])->assertSessionHasErrors();
        $this->verificar('login_fallido', 'Fallido');
    }

    public function test_registra_usuario_inactivo(): void
    {
        $user = User::factory()->create(['estado' => 'Inactivo']);
        $this->ingresar($user)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->verificar('login_usuario_inactivo', 'Denegado', cuenta: $user);
    }

    public function test_registra_rol_inactivo(): void
    {
        $user = User::factory()->create();
        $user->rol->update(['estado' => 'Inactivo']);
        $this->ingresar($user)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->verificar('login_rol_inactivo', 'Denegado', cuenta: $user);
    }

    public function test_registra_entidad_inactiva(): void
    {
        $user = User::factory()->create();
        $user->entidad->update(['estado' => 'Inactivo']);
        $this->ingresar($user)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->verificar('login_entidad_inactiva', 'Denegado', cuenta: $user);
    }

    public function test_registra_bloqueo_por_intentos(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->ingresar($user, 'clave-incorrecta')->assertSessionHasErrors('email');
        }
        $this->ingresar($user)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->verificar('login_bloqueado', 'Denegado', cuenta: $user);
        $this->assertSame(5, Auditoria::where('accion', 'login_fallido')->count());
    }

    public function test_registra_cierre_obligatorio(): void
    {
        $user = User::factory()->create(['estado' => 'Inactivo']);
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->verificar('logout_forzado', 'Exitoso', $user);
    }

    public function test_registra_cambio_de_password_sin_credenciales(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'Nueva-clave-2026',
            'password_confirmation' => 'Nueva-clave-2026',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nueva-clave-2026', $user->fresh()->password));
        $this->verificar('cambiar_password', 'Exitoso', $user);
        $registro = Auditoria::where('accion', 'cambiar_password')->sole();
        $this->assertNull($registro->valores_anteriores);
        $this->assertNull($registro->valores_nuevos);
        $this->assertStringNotContainsString('Nueva-clave-2026', $registro->toJson());
        $this->assertStringNotContainsString($user->fresh()->password, $registro->toJson());
    }

    public function test_registra_cambio_de_password_fallido(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'incorrecta',
            'password' => 'Nueva-clave-2026',
            'password_confirmation' => 'Nueva-clave-2026',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->verificar('cambiar_password', 'Fallido', $user);
    }

    public function test_registra_solicitud_de_recuperacion(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);
        $this->verificar('solicitar_recuperacion', 'Exitoso', cuenta: $user);
    }

    public function test_registra_solicitud_de_recuperacion_fallida(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => 'desconocido@example.test'])->assertSessionHasErrors('email');
        $this->verificar('solicitar_recuperacion', 'Fallido');
    }

    public function test_registra_restablecimiento_de_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);
        $notification = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notification);
        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'Nueva-clave-2026',
            'password_confirmation' => 'Nueva-clave-2026',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Nueva-clave-2026', $user->fresh()->password));
        $this->verificar('restablecer_password', 'Exitoso', $user);
        $registro = Auditoria::where('accion', 'restablecer_password')->sole();
        $this->assertNull($registro->valores_nuevos);
        $this->assertStringNotContainsString($notification->token, $registro->toJson());
    }

    public function test_registra_restablecimiento_fallido(): void
    {
        $user = User::factory()->create();
        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => 'token-invalido',
            'password' => 'Nueva-clave-2026',
            'password_confirmation' => 'Nueva-clave-2026',
        ])->assertSessionHasErrors('email');
        $this->verificar('restablecer_password', 'Fallido', cuenta: $user);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_registra_confirmacion_de_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/confirm-password', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->verificar('confirmar_password', 'Exitoso', $user);
    }

    public function test_registra_confirmacion_de_password_fallida(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/confirm-password', ['password' => 'incorrecta'])->assertSessionHasErrors('password');
        $this->verificar('confirmar_password', 'Fallido', $user);
    }

    public function test_registra_acceso_denegado_a_modulo(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('planes.listar'))->assertForbidden();
        $this->verificar('acceso_denegado', 'Denegado', $user);
    }
}
