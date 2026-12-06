<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Entidad;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

class AuditoriaConsolidacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function usuario(array $acciones = ['ver']): User
    {
        $rol = Rol::factory()->create();
        foreach ($acciones as $accion) {
            $permiso = Permiso::firstOrCreate(
                ['modulo' => 'auditoria', 'accion' => $accion],
                ['nombre' => 'Auditoría '.$accion]
            );
            $rol->permisos()->syncWithoutDetaching([$permiso->id]);
        }

        return User::factory()->create(['rol_id' => $rol->id]);
    }

    private function registro(User $usuario, string $modulo = 'planes', int $id = 1, string $descripcion = 'Cambio de prueba'): Auditoria
    {
        return app(AuditoriaService::class)->registrar(
            modulo: $modulo,
            accion: 'editar',
            descripcion: $descripcion,
            usuario: $usuario,
            entidadId: $usuario->entidad_id,
            recursoTipo: 'Plan',
            recursoId: $id,
            valoresAnteriores: ['nombre' => 'Anterior'],
            valoresNuevos: ['nombre' => 'Nuevo'],
            camposPermitidos: ['nombre']
        );
    }

    /** Verificar que todas las rutas sean de consulta. */
    public function test_rutas_de_auditoria_son_de_solo_lectura(): void
    {
        $rutas = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($ruta) => str_starts_with($ruta->getName() ?? '', 'auditoria.'));

        $this->assertCount(8, $rutas);

        foreach ($rutas as $ruta) {
            $this->assertSame([], array_diff($ruta->methods(), ['GET', 'HEAD']));
            $this->assertContains('GET', $ruta->methods());
        }
    }

    /** Verificar que la consulta y la descarga no alteren la evidencia. */
    public function test_consultas_y_exportaciones_no_modifican_evidencia(): void
    {
        $usuario = $this->usuario();
        $registro = $this->registro($usuario);
        $antes = $registro->fresh()->getRawOriginal();
        $total = Auditoria::count();

        $this->actingAs($usuario)->get(route('auditoria.recurso', $registro->id))->assertOk();
        $respuesta = $this->get(route('auditoria.recurso.exportar', [
            'id' => $registro->id,
            'formato' => 'excel',
        ]))->assertOk();
        $this->assertNotEmpty($respuesta->streamedContent());
        $this->assertSame($total, Auditoria::count());
        $despues = $registro->fresh()->getRawOriginal();

        // Ordenar las claves antes de comparar los registros.
        ksort($antes);
        ksort($despues);

        // Verificar que la evidencia permanezca intacta.
        $this->assertSame($antes, $despues);
            }

            /** Verificar la protección de las instancias Eloquent. */
            public function test_modelo_rechaza_modificacion_y_eliminacion(): void
            {
                $registro = $this->registro($this->usuario());
                $antes = $registro->getRawOriginal();
                $rechazadas = 0;

                try {
                    $registro->update(['descripcion' => 'Alteración']);
                } catch (LogicException $excepcion) {
                    $rechazadas++;
                }

                try {
                    $registro->fresh()->delete();
                } catch (LogicException $excepcion) {
                    $rechazadas++;
                }

                $this->assertSame(2, $rechazadas);
                $despues = $registro->fresh()->getRawOriginal();

        // Ordenar las claves antes de comparar los registros.
        ksort($antes);
        ksort($despues);

        // Verificar que la evidencia permanezca intacta.
        $this->assertSame($antes, $despues);
            }

            /** Rechazar formatos y secciones que no están permitidos. */
            public function test_exportaciones_rechazan_parametros_de_ruta_invalidos(): void
            {
                $usuario = $this->usuario();
                $registro = $this->registro($usuario);
                $this->actingAs($usuario);

                foreach ([
                    route('auditoria.exportar', ['seccion' => 'bitacora', 'formato' => 'csv']),
                    route('auditoria.exportar', ['seccion' => 'invalida', 'formato' => 'excel']),
                    route('auditoria.recurso.exportar', ['id' => $registro->id, 'formato' => 'csv']),
                ] as $ruta) {
                    $this->get($ruta)->assertNotFound();
                }
            }

            /** Comprobar que los documentos no se almacenen en cachés compartidas. */
            public function test_consultas_y_reportes_utilizan_cache_privada(): void
            {
                $usuario = $this->usuario();
                $registro = $this->registro($usuario);
                $this->actingAs($usuario);

                foreach ([
                    route('auditoria.index'),
                    route('auditoria.detalle', $registro->id),
                    route('auditoria.recurso.exportar', ['id' => $registro->id, 'formato' => 'excel']),
                ] as $ruta) {
                    $respuesta = $this->get($ruta)->assertOk();
                    $cache = $respuesta->headers->get('Cache-Control') ?? '';
                    $this->assertStringContainsString('no-store', $cache);
                    $this->assertStringContainsString('private', $cache);
                }
            }

            /** Comprobar que el servicio no recorte silenciosamente una exportación. */
            public function test_servicio_rechaza_exportacion_que_supera_limite(): void
            {
                $usuario = $this->usuario();
                $this->registro($usuario);
                $this->registro($usuario);
                $servicio = app(AuditoriaService::class);

                $this->assertCount(2, $servicio->obtenerExportacion($usuario, [], 2));

                try {
                    $servicio->obtenerExportacion($usuario, [], 1);
                    $this->fail('La exportación debió ser rechazada.');
                } catch (\Symfony\Component\HttpKernel\Exception\HttpException $excepcion) {
                    $this->assertSame(422, $excepcion->getStatusCode());
                }
            }
        }
