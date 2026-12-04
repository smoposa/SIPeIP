<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Entidad;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use App\Services\EntidadService;
use App\Services\RoleService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AuditoriaAdministracionTest extends TestCase
{
    use RefreshDatabase;

    private function administrador(): User
    {
        $rol = Rol::factory()->create(['codigo' => 'ADMIN_GLOBAL']);
        $usuario = User::factory()->create(['rol_id' => $rol->id, 'entidad_id' => null]);
        $this->actingAs($usuario);
        return $usuario;
    }

    private function evento(string $modulo, string $accion, int $id): Auditoria
    {
        return Auditoria::where('modulo', $modulo)->where('accion', $accion)
            ->where('recurso_id', (string) $id)->latest('id')->firstOrFail();
    }

    private function permiso(string $accion): Permiso
    {
        return Permiso::firstOrCreate(['modulo' => 'planes', 'accion' => $accion], ['nombre' => $accion . ' planes']);
    }

    public function test_registra_creacion_de_usuario_sin_credenciales(): void
    {
        $actor = $this->administrador();
        $entidad = Entidad::factory()->create();
        $rol = Rol::factory()->create();
        $datos = User::factory()->make(['rol_id' => $rol->id, 'entidad_id' => $entidad->id])->getAttributes();
        $datos['password'] = 'clave-de-prueba';
        $usuario = app(UserService::class)->crear($datos, $actor);
        $evento = $this->evento('usuarios', 'crear', $usuario->id);
        $this->assertEquals($actor->id, $evento->usuario_id);
        $this->assertEquals($entidad->id, $evento->entidad_id);
        $this->assertNull($evento->valores_anteriores);
        $this->assertArrayNotHasKey('password', $evento->valores_nuevos);
        $this->assertArrayNotHasKey('remember_token', $evento->valores_nuevos);
        $this->assertArrayNotHasKey('identificacion', $evento->valores_nuevos);
    }

    public function test_registra_solo_los_campos_modificados_del_usuario(): void
    {
        $this->administrador();
        $usuario = User::factory()->create(['cargo' => 'Analista']);
        app(UserService::class)->actualizar($usuario, ['cargo' => 'Director']);
        $evento = $this->evento('usuarios', 'editar', $usuario->id);
        $this->assertSame(['cargo' => 'Analista'], $evento->valores_anteriores);
        $this->assertSame(['cargo' => 'Director'], $evento->valores_nuevos);
    }

    public function test_registra_activacion_y_desactivacion_de_usuario(): void
    {
        $actor = $this->administrador();
        $usuario = User::factory()->create();
        $servicio = app(UserService::class);
        $servicio->cambiarEstado($usuario, 'Inactivo', $actor);
        $this->assertSame(['estado' => 'Inactivo'], $this->evento('usuarios', 'cambiar_estado', $usuario->id)->valores_nuevos);
        $servicio->cambiarEstado($usuario, 'Activo', $actor);
        $this->assertSame(['estado' => 'Activo'], $this->evento('usuarios', 'cambiar_estado', $usuario->id)->valores_nuevos);
        $this->assertDatabaseCount('auditorias', 2);
    }

    public function test_registra_cambio_de_rol_del_usuario(): void
    {
        $actor = $this->administrador();
        $usuario = User::factory()->create();
        $anterior = $usuario->rol_id;
        $rol = Rol::factory()->create();
        app(UserService::class)->cambiarRol($usuario, $rol->id, $actor);
        $evento = $this->evento('usuarios', 'cambiar_rol', $usuario->id);
        $this->assertEquals($anterior, $evento->valores_anteriores['rol_id']);
        $this->assertEquals($rol->id, $evento->valores_nuevos['rol_id']);
    }

    public function test_registra_traslado_en_ambas_entidades(): void
    {
        $this->administrador();
        $usuario = User::factory()->create();
        $origen = $usuario->entidad_id;
        $destino = Entidad::factory()->create();
        app(UserService::class)->cambiarEntidad($usuario, $destino->id);
        $eventos = Auditoria::where('accion', 'cambiar_entidad')->get();
        $this->assertCount(2, $eventos);
        $this->assertEqualsCanonicalizing([$origen, $destino->id], $eventos->pluck('entidad_id')->all());
        foreach ($eventos as $evento) {
            $this->assertEquals($origen, $evento->valores_anteriores['entidad_id']);
            $this->assertEquals($destino->id, $evento->valores_nuevos['entidad_id']);
        }
    }

    public function test_registra_cambio_administrativo_de_password_sin_valores(): void
    {
        $actor = $this->administrador();
        $usuario = User::factory()->create();
        app(UserService::class)->cambiarPassword($usuario, 'clave-nueva-segura');
        $evento = $this->evento('usuarios', 'cambiar_password', $usuario->id);
        $this->assertEquals($actor->id, $evento->usuario_id);
        $this->assertNull($evento->valores_anteriores);
        $this->assertNull($evento->valores_nuevos);
        $this->assertTrue(Hash::check('clave-nueva-segura', $usuario->fresh()->password));
    }

    public function test_registra_creacion_de_rol_y_sus_permisos(): void
    {
        $actor = $this->administrador();
        $permiso = $this->permiso('ver');
        $rol = app(RoleService::class)->crear(['nombre' => 'Rol de prueba', 'descripcion' => 'Prueba', 'permisos' => [$permiso->id]]);
        $this->assertEquals($actor->id, $this->evento('roles', 'crear', $rol->id)->usuario_id);
        $evento = $this->evento('roles', 'asignar_permiso', $rol->id);
        $this->assertSame('planes.ver', $evento->valores_nuevos['permiso']);
        $this->assertTrue($evento->valores_nuevos['asignado']);
    }

    public function test_registra_edicion_y_estado_de_rol(): void
    {
        $this->administrador();
        $rol = Rol::factory()->create(['nombre' => 'Anterior']);
        $servicio = app(RoleService::class);
        $servicio->actualizar($rol, ['nombre' => 'Nuevo', 'asignable_institucion' => false]);
        $this->assertSame('Anterior', $this->evento('roles', 'editar', $rol->id)->valores_anteriores['nombre']);
        $this->assertSame('Nuevo', $this->evento('roles', 'editar', $rol->id)->valores_nuevos['nombre']);
        $servicio->actualizarEstado($rol, false);
        $this->assertSame(['estado' => 'Inactivo'], $this->evento('roles', 'cambiar_estado', $rol->id)->valores_nuevos);
    }

    public function test_registra_permisos_agregados_y_retirados_sin_duplicados(): void
    {
        $this->administrador();
        $rol = Rol::factory()->create();
        $ver = $this->permiso('ver');
        $editar = $this->permiso('editar');
        $rol->permisos()->attach($ver->id);
        $servicio = app(RoleService::class);
        $servicio->actualizarPermisos($rol, [$editar->id]);
        $this->assertSame('planes.ver', $this->evento('roles', 'revocar_permiso', $rol->id)->valores_anteriores['permiso']);
        $this->assertFalse($this->evento('roles', 'revocar_permiso', $rol->id)->valores_nuevos['asignado']);
        $this->assertSame('planes.editar', $this->evento('roles', 'asignar_permiso', $rol->id)->valores_nuevos['permiso']);
        $servicio->actualizarPermisos($rol, [$editar->id]);
        $this->assertDatabaseCount('auditorias', 2);
    }

    public function test_registra_cambios_masivos_de_asignacion_institucional(): void
    {
        $this->administrador();
        $a = Rol::factory()->create(['asignable_institucion' => true]);
        $b = Rol::factory()->create(['asignable_institucion' => false]);
        app(RoleService::class)->actualizarAsignacionInstitucional([$b->id]);
        $this->assertFalse($this->evento('roles', 'cambiar_asignacion_institucional', $a->id)->valores_nuevos['asignable_institucion']);
        $this->assertTrue($this->evento('roles', 'cambiar_asignacion_institucional', $b->id)->valores_nuevos['asignable_institucion']);
    }

    public function test_registra_creacion_edicion_y_estado_de_entidad(): void
    {
        $actor = $this->administrador();
        $servicio = app(EntidadService::class);
        $entidad = $servicio->crear(Entidad::factory()->make()->getAttributes());
        $this->assertEquals($actor->id, $this->evento('entidades', 'crear', $entidad->id)->usuario_id);
        $nombre = $entidad->nombre;
        $servicio->actualizar($entidad, ['nombre' => 'Entidad actualizada']);
        $this->assertSame(['nombre' => $nombre], $this->evento('entidades', 'editar', $entidad->id)->valores_anteriores);
        $servicio->actualizarEstado($entidad, false);
        $this->assertSame(['estado' => 'Inactivo'], $this->evento('entidades', 'cambiar_estado', $entidad->id)->valores_nuevos);
    }

    public function test_no_registra_edicion_sin_cambios(): void
    {
        $this->administrador();
        $usuario = User::factory()->create(['cargo' => 'Analista']);
        app(UserService::class)->actualizar($usuario, ['cargo' => 'Analista']);
        $this->assertDatabaseCount('auditorias', 0);
    }

    public function test_registra_edicion_del_perfil(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->patch('/profile', ['name' => 'Nombre nuevo', 'email' => $usuario->email])->assertSessionHasNoErrors();
        $evento = $this->evento('usuarios', 'editar_perfil', $usuario->id);
        $this->assertSame(['name' => 'Nombre nuevo'], $evento->valores_nuevos);
    }

    public function test_conserva_auditoria_al_eliminar_cuenta_propia(): void
    {
        $usuario = User::factory()->create();
        $id = $usuario->id;
        $nombre = $usuario->name;
        $this->actingAs($usuario)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertModelMissing($usuario);
        $evento = $this->evento('usuarios', 'eliminar_cuenta', $id);
        $this->assertEquals($id, $evento->usuario_id);
        $this->assertSame($nombre, $evento->usuario_nombre);
        $this->assertNull($evento->valores_nuevos);
        $this->assertArrayNotHasKey('password', $evento->valores_anteriores);
    }

    public function test_revierte_modificacion_si_falla_auditoria(): void
    {
        $this->administrador();
        $usuario = User::factory()->create(['cargo' => 'Analista']);
        $this->mock(AuditoriaRepositoryInterface::class, function ($mock) {
            $mock->shouldReceive('registrar')->once()->andThrow(new RuntimeException('Error simulado de auditoría.'));
        });
        try {
            app(UserService::class)->actualizar($usuario, ['cargo' => 'Director']);
            $this->fail('La operación debía revertirse.');
        } catch (RuntimeException $e) {
            $this->assertSame('Error simulado de auditoría.', $e->getMessage());
        }
        $this->assertSame('Analista', $usuario->fresh()->cargo);
        $this->assertDatabaseCount('auditorias', 0);
    }

    public function test_registra_denegacion_desde_autorizacion_del_controlador(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);
        $controlador = new class extends \App\Http\Controllers\Controller {
            public function probar(): void { $this->autorizar('usuarios', 'editar'); }
        };
        try {
            $controlador->probar();
            $this->fail('La acción debía ser denegada.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertDatabaseHas('auditorias', ['usuario_id' => $usuario->id, 'modulo' => 'seguridad', 'accion' => 'acceso_denegado', 'recurso_id' => 'usuarios', 'resultado' => 'Denegado']);
    }
}
