<?php

namespace Tests\Feature;

use App\Models\{Auditoria, Entidad, Permiso, Rol, User};
use App\Services\AuditoriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditoriaInterfazTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function usuario(string $codigo = 'AUDITOR_INSTITUCIONAL', array $acciones = ['ver']): User
    {
        $rol = Rol::factory()->create(['codigo' => $codigo]);
        foreach ($acciones as $accion) {
            $permiso = Permiso::firstOrCreate(['modulo' => 'auditoria', 'accion' => $accion], ['nombre' => 'Auditoría '.$accion]);
            $rol->permisos()->syncWithoutDetaching([$permiso->id]);
        }
        return User::factory()->create(['rol_id' => $rol->id]);
    }

    private function registro(User $usuario, ?int $entidad, string $modulo = 'planes', string $resultado = 'Exitoso', string $descripcion = 'Actividad de prueba'): Auditoria
    {
        return app(AuditoriaService::class)->registrar(modulo: $modulo, accion: 'editar', descripcion: $descripcion,
            usuario: $usuario, entidadId: $entidad, recursoTipo: 'Plan', recursoId: 1,
            valoresAnteriores: ['nombre' => 'Nombre anterior'], valoresNuevos: ['nombre' => 'Nombre nuevo'],
            resultado: $resultado, camposPermitidos: ['nombre']);
    }

    public function test_invitado_y_usuario_sin_permiso_no_acceden(): void
    {
        $this->get(route('auditoria.index'))->assertRedirect(route('login'));
        $usuario = $this->usuario('ANALISTA_INVERSION', []);
        $registro = $this->registro($usuario, $usuario->entidad_id);
        $this->actingAs($usuario)->get(route('auditoria.index'))->assertForbidden();
        $this->get(route('auditoria.detalle', $registro->id))->assertForbidden();
    }

    public function test_auditor_institucional_solo_ve_su_entidad_en_listado_resumen_y_opciones(): void
    {
        $auditor = $this->usuario();
        $otro = User::factory()->create(['entidad_id' => Entidad::factory()->create()->id]);
        $propio = $this->registro($auditor, $auditor->entidad_id, 'planes', 'Exitoso');
        $ajeno = $this->registro($otro, $otro->entidad_id, 'proyectos', 'Fallido');
        $global = $this->registro($otro, null, 'ods', 'Denegado');
        $this->actingAs($auditor)->get(route('auditoria.index', ['entidad_id' => $otro->entidad_id]))
            ->assertOk()->assertViewHas('registros', fn ($p) => $p->total() === 1 && $p->items()[0]->id === $propio->id)
            ->assertViewHas('resumen', ['total'=>1,'exitosos'=>1,'fallidos'=>0,'denegados'=>0])
            ->assertViewHas('opciones', fn ($o) => $o['entidades']->isEmpty() && $o['usuarios']->pluck('usuario_id')->all() === [$auditor->id] && $o['modulos']->all() === ['planes']);
        foreach ([$ajeno, $global] as $r) {
            $this->get(route('auditoria.detalle', $r->id))->assertNotFound();
            $this->get(route('auditoria.index', ['detalle' => $r->id]))->assertNotFound();
        }
    }

    public function test_global_consulta_todas_las_entidades_y_filtra_alcance_global(): void
    {
        $admin = $this->usuario('ADMIN_GLOBAL', ['ver','ver_global']);
        $otro = User::factory()->create();
        $this->registro($admin, $admin->entidad_id);
        $this->registro($otro, $otro->entidad_id, 'proyectos', 'Fallido');
        $global = $this->registro($admin, null, 'ods', 'Denegado');
        $this->actingAs($admin)->get(route('auditoria.index'))->assertOk()
            ->assertViewHas('resumen', ['total'=>3,'exitosos'=>1,'fallidos'=>1,'denegados'=>1]);
        $this->get(route('auditoria.index', ['entidad_id'=>'global']))->assertOk()
            ->assertViewHas('registros', fn ($p) => $p->total() === 1 && $p->items()[0]->id === $global->id);
        $this->get(route('auditoria.detalle', $global->id))->assertOk();
    }

    public function test_paginacion_filtros_y_resumen_utilizan_el_mismo_alcance(): void
    {
        $admin = $this->usuario('ADMIN_GLOBAL', ['ver','ver_global']);
        for ($i=0; $i<16; $i++) $this->registro($admin, $admin->entidad_id);
        $this->registro($admin, null, 'ods', 'Fallido');
        $this->actingAs($admin)->get(route('auditoria.index', ['modulo'=>'planes','resultado'=>'Exitoso']))->assertOk()
            ->assertViewHas('registros', fn ($p) => $p->total() === 16 && $p->count() === 7 && str_contains($p->nextPageUrl(), 'modulo=planes'))
            ->assertViewHas('resumen', ['total'=>16,'exitosos'=>16,'fallidos'=>0,'denegados'=>0]);
        $this->get(route('auditoria.index', ['modulo'=>'planes','per_page'=>10,'page'=>2]))->assertOk()
            ->assertViewHas('registros', fn ($p) => $p->perPage() === 10 && $p->count() === 6);
    }

    public function test_detalle_conserva_filtros_y_escapa_contenido(): void
    {
        $usuario = $this->usuario();
        $r = $this->registro($usuario, $usuario->entidad_id, descripcion: '<script>alert(1)</script>');
        $this->actingAs($usuario)->get(route('auditoria.index', ['modulo'=>'planes','detalle'=>$r->id]))->assertOk()
            ->assertSee('panelAuditoria')->assertSee('Nombre anterior')->assertSee('Nombre nuevo')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertViewHas('parametros', fn ($p) => $p['modulo'] === 'planes' && !isset($p['detalle']));
        $this->get(route('auditoria.detalle', $r->id))->assertOk()->assertSee('Nombre anterior');
    }

    public function test_fechas_corresponden_al_dia_de_ecuador_continental(): void
    {
        $usuario = $this->usuario();
        $a = $this->registro($usuario, $usuario->entidad_id);
        $b = $this->registro($usuario, $usuario->entidad_id);
        DB::table('auditorias')->where('id',$a->id)->update(['created_at'=>'2026-12-04 04:59:59']);
        DB::table('auditorias')->where('id',$b->id)->update(['created_at'=>'2026-12-04 05:00:00']);
        $this->actingAs($usuario)->get(route('auditoria.index', ['fecha_desde'=>'2026-12-03','fecha_hasta'=>'2026-12-03']))->assertOk()
            ->assertViewHas('registros', fn ($p) => $p->total() === 1 && $p->items()[0]->id === $a->id)->assertSee('03/12/2026')->assertSee('23:59:59');
    }

    public function test_valida_filtros_y_no_existen_rutas_de_escritura(): void
    {
        $usuario = $this->usuario();

        // La bitácora es una ruta web: los errores vuelven al formulario.
        $respuesta = $this->actingAs($usuario)
            ->from(route('auditoria.index'))
            ->get(route('auditoria.index', [
                'per_page'    => 100,
                'fecha_desde' => '2026-12-05',
                'fecha_hasta' => '2026-12-03',
            ]));

        $this->assertSame(302, $respuesta->getStatusCode());
        $this->assertSame(
            route('auditoria.index'),
            $respuesta->headers->get('Location')
        );

        // Verificar los dos errores de validación en la sesión web.
        $errores = session()->get('errors');

        // Laravel serializa la bolsa de errores cuando la sesión usa JSON.
        if ($errores instanceof \Illuminate\Support\ViewErrorBag) {
            $mensajes = $errores->getBag('default')->getMessages();
        } else {
            $this->assertIsArray($errores);
            $mensajes = $errores['default']['messages'] ?? null;
        }

        $this->assertIsArray($mensajes);

        foreach (['per_page', 'fecha_hasta'] as $campo) {
            $this->assertArrayHasKey($campo, $mensajes);
            $this->assertIsArray($mensajes[$campo]);
            $this->assertNotEmpty($mensajes[$campo]);
        }

        // El módulo solo admite consultas: rechazar métodos de escritura.
        $respuestaCreacion = $this->post(route('auditoria.index'), []);
        $this->assertSame(405, $respuestaCreacion->getStatusCode());

        $respuestaEliminacion = $this->delete(route('auditoria.detalle', 1));
        $this->assertSame(405, $respuestaEliminacion->getStatusCode());
    }

    public function test_resumen_global_y_estadisticas_institucionales(): void
    {
        $auditor = $this->usuario();
        $otro = User::factory()->create();
        $this->registro($auditor, $auditor->entidad_id);
        $this->registro($otro, $otro->entidad_id, 'proyectos', 'Fallido');
        $this->actingAs($auditor)->get(route('auditoria.resumen'))->assertOk()
            ->assertViewHas('resumen', ['total'=>1,'exitosos'=>1,'fallidos'=>0,'denegados'=>0])
            ->assertViewHas('modulos', fn ($m) => $m->pluck('modulo')->all() === ['planes'])
            ->assertViewHas('dias', fn ($d) => count($d) === 7 && array_sum(array_column($d,'total')) === 1);
        $admin = $this->usuario('ADMIN_GLOBAL', ['ver','ver_global']);
        $this->actingAs($admin)->get(route('auditoria.resumen'))->assertOk()
            ->assertViewHas('resumen', ['total'=>2,'exitosos'=>1,'fallidos'=>1,'denegados'=>0]);
    }

    public function test_seguridad_no_permite_ampliar_modulo_ni_detalle(): void
    {
        $usuario = $this->usuario();
        $seguridad = $this->registro($usuario,$usuario->entidad_id,'seguridad','Fallido');
        $plan = $this->registro($usuario,$usuario->entidad_id);
        $this->actingAs($usuario)->get(route('auditoria.seguridad',['modulo'=>'planes']))->assertOk()
            ->assertViewHas('registros', fn ($p) => $p->total() === 1 && $p->items()[0]->id === $seguridad->id);
        $this->get(route('auditoria.seguridad',['detalle'=>$plan->id]))->assertNotFound();
        $this->get(route('auditoria.seguridad',['detalle'=>$seguridad->id]))->assertOk()->assertSee('panelAuditoria');
    }

    public function test_historial_excluye_seguridad_y_registros_sin_valores(): void
    {
        $usuario = $this->usuario();
        $plan = $this->registro($usuario,$usuario->entidad_id);
        $seguridad = $this->registro($usuario,$usuario->entidad_id,'seguridad');
        $sinValores = app(AuditoriaService::class)->registrar('planes','consultar','Sin valores', $usuario,$usuario->entidad_id);
        $this->actingAs($usuario)->get(route('auditoria.historial'))->assertOk()
            ->assertViewHas('registros', fn ($p) => $p->total() === 1 && $p->items()[0]->id === $plan->id);
        $this->get(route('auditoria.historial',['detalle'=>$seguridad->id]))->assertNotFound();
        $this->get(route('auditoria.historial',['detalle'=>$sinValores->id]))->assertNotFound();
    }

    public function test_nuevas_secciones_requieren_permiso(): void
    {
        $usuario = $this->usuario('ANALISTA_INVERSION', []);
        foreach (['resumen','seguridad','historial'] as $ruta) {
            $this->actingAs($usuario)->get(route('auditoria.'.$ruta))->assertForbidden();
        }
    }
}
