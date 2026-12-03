<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Entidad;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use LogicException;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crear un usuario con permisos específicos de auditoría.
     */
    private function crearUsuario(
        array $permisos = [],
        ?Entidad $entidad = null
    ): User {

        $rol = Rol::factory()->create();

        foreach ($permisos as $accion) {

            $permiso = Permiso::firstOrCreate(
                [
                    'modulo' => 'auditoria',
                    'accion' => $accion,
                ],
                [
                    'nombre' => ucfirst($accion) . ' auditoria',
                ]
            );

            $rol->permisos()->syncWithoutDetaching([
                $permiso->id,
            ]);
        }

        return User::factory()->create([
            'rol_id' => $rol->id,
            'entidad_id' => $entidad?->id,
        ]);
    }

    /**
     * Registrar una actividad de ejemplo.
     */
    private function registrarActividad(
        User $usuario,
        ?int $entidadId = null,
        string $modulo = 'planes'
    ): Auditoria {

        return app(AuditoriaService::class)->registrar(
            modulo: $modulo,
            accion: 'editar',
            descripcion: 'Se modificó un registro.',
            usuario: $usuario,
            entidadId: $entidadId,
            recursoTipo: 'Plan',
            recursoId: 1,
            valoresAnteriores: [
                'estado' => 'Activo',
            ],
            valoresNuevos: [
                'estado' => 'Inactivo',
            ],
            camposPermitidos: ['estado']
        );
    }

    /**
     * Comprobar el registro de una actividad.
     */
    public function test_se_puede_registrar_una_actividad(): void
    {
        $entidad = Entidad::factory()->create();

        $usuario = $this->crearUsuario([], $entidad);

        $auditoria = $this->registrarActividad(
            $usuario,
            $entidad->id
        );

        $this->assertDatabaseHas('auditorias', [
            'id' => $auditoria->id,
            'usuario_id' => $usuario->id,
            'usuario_nombre' => $usuario->name,
            'entidad_id' => $entidad->id,
            'entidad_nombre' => $entidad->nombre,
            'usuario_entidad_id' => $entidad->id,
            'modulo' => 'planes',
            'accion' => 'editar',
            'resultado' => 'Exitoso',
        ]);
    }

    /**
     * Comprobar los valores anteriores y nuevos.
     */
    public function test_se_conservan_los_valores_modificados(): void
    {
        $entidad = Entidad::factory()->create();

        $usuario = $this->crearUsuario([], $entidad);

        $auditoria = $this->registrarActividad(
            $usuario,
            $entidad->id
        )->fresh();

        $this->assertSame(
            ['estado' => 'Activo'],
            $auditoria->valores_anteriores
        );

        $this->assertSame(
            ['estado' => 'Inactivo'],
            $auditoria->valores_nuevos
        );
    }

    /**
     * Comprobar la exclusión de información sensible.
     */
    public function test_no_se_almacenan_datos_sensibles(): void
    {
        $usuario = $this->crearUsuario();

        $auditoria = app(AuditoriaService::class)->registrar(
            modulo: 'usuarios',
            accion: 'cambiar_password',
            descripcion: 'Se actualizó la contraseña.',
            usuario: $usuario,
            valoresAnteriores: [
                'password' => 'clave_anterior',
                'remember_token' => 'token_anterior',
                'estado' => 'Activo',
                'identificacion' => '1234567890',
            ],
            valoresNuevos: [
                'password' => 'clave_nueva',
                'remember_token' => 'token_nuevo',
                'estado' => 'Activo',
                'identificacion' => '1234567890',
            ],
            camposPermitidos: [
                'password',
                'remember_token',
                'estado',
                'identificacion',
            ]
        )->fresh();

        $this->assertSame(
            ['estado' => 'Activo'],
            $auditoria->valores_anteriores
        );

        $this->assertSame(
            ['estado' => 'Activo'],
            $auditoria->valores_nuevos
        );
    }

    /**
     * Comprobar que únicamente se guardan campos autorizados.
     */
    public function test_solo_se_registran_campos_permitidos(): void
    {
        $usuario = $this->crearUsuario();

        $auditoria = app(AuditoriaService::class)->registrar(
            modulo: 'usuarios',
            accion: 'editar',
            descripcion: 'Se actualizó un usuario.',
            usuario: $usuario,
            valoresNuevos: [
                'estado' => 'Activo',
                'cargo' => 'Analista',
            ],
            camposPermitidos: ['estado']
        )->fresh();

        $this->assertSame(
            ['estado' => 'Activo'],
            $auditoria->valores_nuevos
        );
    }

    /**
     * Impedir la modificación de registros de auditoría.
     */
    public function test_no_se_puede_modificar_una_auditoria(): void
    {
        $usuario = $this->crearUsuario();

        $auditoria = $this->registrarActividad($usuario);

        $this->expectException(LogicException::class);

        $auditoria->update([
            'descripcion' => 'Registro modificado.',
        ]);
    }

    /**
     * Impedir la eliminación de registros de auditoría.
     */
    public function test_no_se_puede_eliminar_una_auditoria(): void
    {
        $usuario = $this->crearUsuario();

        $auditoria = $this->registrarActividad($usuario);

        $this->expectException(LogicException::class);

        $auditoria->delete();
    }

    /**
     * Comprobar el aislamiento entre instituciones.
     */
    public function test_auditor_solo_consulta_su_entidad(): void
    {
        $entidadA = Entidad::factory()->create();

        $entidadB = Entidad::factory()->create();

        $auditor = $this->crearUsuario(
            ['ver'],
            $entidadA
        );

        $otroUsuario = $this->crearUsuario(
            [],
            $entidadB
        );

        $registroA = $this->registrarActividad(
            $auditor,
            $entidadA->id
        );

        $this->registrarActividad(
            $otroUsuario,
            $entidadB->id
        );

        $resultado = app(AuditoriaService::class)->listar(
            $auditor
        );

        $this->assertEquals(1, $resultado->total());

        $this->assertEquals(
            $registroA->id,
            $resultado->items()[0]->id
        );
    }

    /**
     * Impedir el acceso al detalle de otra institución.
     */
    public function test_auditor_no_consulta_detalle_de_otra_entidad(): void
    {
        $entidadA = Entidad::factory()->create();

        $entidadB = Entidad::factory()->create();

        $auditor = $this->crearUsuario(
            ['ver'],
            $entidadA
        );

        $otroUsuario = $this->crearUsuario(
            [],
            $entidadB
        );

        $registro = $this->registrarActividad(
            $otroUsuario,
            $entidadB->id
        );

        $this->expectException(
            ModelNotFoundException::class
        );

        app(AuditoriaService::class)->obtenerDetalle(
            $registro->id,
            $auditor
        );
    }

    /**
     * Comprobar el acceso global autorizado.
     */
    public function test_usuario_autorizado_consulta_todas_las_entidades(): void
    {
        $entidadA = Entidad::factory()->create();

        $entidadB = Entidad::factory()->create();

        $administrador = $this->crearUsuario([
            'ver',
            'ver_global',
        ]);

        $usuarioA = $this->crearUsuario([], $entidadA);

        $usuarioB = $this->crearUsuario([], $entidadB);

        $this->registrarActividad(
            $usuarioA,
            $entidadA->id
        );

        $this->registrarActividad(
            $usuarioB,
            $entidadB->id
        );

        $this->registrarActividad($administrador);

        $resultado = app(AuditoriaService::class)->listar(
            $administrador
        );

        $this->assertEquals(3, $resultado->total());
    }

    /**
     * Impedir consultas a usuarios sin permisos.
     */
    public function test_usuario_sin_permiso_no_consulta_auditorias(): void
    {
        $entidad = Entidad::factory()->create();

        $usuario = $this->crearUsuario([], $entidad);

        try {

            app(AuditoriaService::class)->listar($usuario);

            $this->fail(
                'El usuario no debería acceder a auditoría.'
            );

        } catch (HttpException $exception) {

            $this->assertEquals(
                403,
                $exception->getStatusCode()
            );
        }
    }

    /**
     * Impedir consultas institucionales sin entidad asignada.
     */
    public function test_usuario_sin_entidad_no_consulta_auditoria_institucional(): void
    {
        $usuario = $this->crearUsuario(['ver']);

        try {

            app(AuditoriaService::class)->listar($usuario);

            $this->fail(
                'El usuario no debería consultar sin entidad.'
            );

        } catch (HttpException $exception) {

            $this->assertEquals(
                403,
                $exception->getStatusCode()
            );
        }
    }

    /**
     * Comprobar los filtros de búsqueda.
     */
    public function test_se_pueden_filtrar_las_auditorias(): void
    {
        $usuario = $this->crearUsuario([
            'ver',
            'ver_global',
        ]);

        $this->registrarActividad(
            $usuario,
            null,
            'planes'
        );

        $this->registrarActividad(
            $usuario,
            null,
            'usuarios'
        );

        $resultado = app(AuditoriaService::class)->listar(
            $usuario,
            ['modulo' => 'planes']
        );

        $this->assertEquals(1, $resultado->total());

        $this->assertEquals(
            'planes',
            $resultado->items()[0]->modulo
        );
    }

    /**
     * Comprobar la paginación estándar.
     */
    public function test_auditoria_utiliza_paginacion_estandar(): void
    {
        $usuario = $this->crearUsuario([
            'ver',
            'ver_global',
        ]);

        for ($i = 0; $i < 16; $i++) {

            $this->registrarActividad($usuario);
        }

        $servicio = app(AuditoriaService::class);

        $resultado = $servicio->listar($usuario);

        $this->assertEquals(16, $resultado->total());

        $this->assertEquals(7, $resultado->perPage());

        $this->assertCount(7, $resultado->items());

        $this->assertEquals(
            10,
            $servicio->listar($usuario, [], 10)->perPage()
        );

        $this->assertEquals(
            15,
            $servicio->listar($usuario, [], 15)->perPage()
        );

        $this->assertEquals(
            7,
            $servicio->listar($usuario, [], 100)->perPage()
        );
    }

    /**
     * Comprobar el registro de eventos sin usuario autenticado.
     */
    public function test_se_puede_registrar_una_actividad_sin_usuario(): void
    {
        $auditoria = app(AuditoriaService::class)->registrar(
            modulo: 'seguridad',
            accion: 'login_fallido',
            descripcion: 'Intento de acceso fallido.',
            resultado: 'Fallido'
        );

        $this->assertDatabaseHas('auditorias', [
            'id' => $auditoria->id,
            'usuario_id' => null,
            'modulo' => 'seguridad',
            'accion' => 'login_fallido',
            'resultado' => 'Fallido',
        ]);
    }
}
