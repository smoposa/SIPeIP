<?php

namespace Tests\Feature;

use App\Models\{AgendaOds, Auditoria, Entidad, Indicador, Meta, Objetivo, Ods, Pnd, PndEje, PndObjetivo, Programa, Proyecto, Avance, Presupuesto, Macrosector, Sector, Subsector, Rol, User};
use App\Services\{AuditoriaService, PlanService, ProgramaService, PresupuestoService, AvanceService};
use App\Repositories\Contracts\ProgramaRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class AuditoriaInversionTest extends TestCase
{
    use RefreshDatabase;

    private function ingresar(): User
    {
        $rol = Rol::factory()->create(['codigo' => 'DIRECTOR_INVERSION']);
        $this->asignarPermisosRol($rol);
        $usuario = User::factory()->create(['rol_id' => $rol->id, 'estado' => 'Activo']);
        $this->actingAs($usuario);
        return $usuario;
    }

    private function eventos($modelo)
    {
        return Auditoria::query()->where('recurso_tipo', class_basename($modelo))->where('recurso_id', (string) $modelo->getKey());
    }

    private function programa(User $usuario): Programa
    {
        return Programa::create(['entidad_id' => $usuario->entidad_id, 'codigo' => 'PROG-001', 'nombre' => 'Programa de prueba',
            'periodo_inicio' => 2026, 'periodo_fin' => 2030, 'responsable_id' => $usuario->id,
            'estado' => 'Activo', 'estado_proceso' => 'Borrador', 'usuario_id' => $usuario->id]);
    }

    private function proyecto(Programa $programa, User $usuario): Proyecto
    {
        $macro = Macrosector::create(['nombre' => 'Macro auditoría', 'estado' => 'Activo']);
        $sector = Sector::create(['macrosector_id' => $macro->id, 'nombre' => 'Sector auditoría', 'estado' => 'Activo']);
        $sub = Subsector::create(['sector_id' => $sector->id, 'codigo' => 'AUD-01', 'nombre' => 'Subsector auditoría', 'nivel_gobierno' => 'Nacional', 'estado' => 'Activo']);
        return Proyecto::create(['programa_id' => $programa->id, 'entidad_id' => $usuario->entidad_id,
            'subsector_id' => $sub->id, 'codigo' => 'PRY-001', 'nombre' => 'Proyecto auditoría', 'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2028-12-31', 'presupuesto_aprobado' => 250000, 'responsable_id' => $usuario->id,
            'estado' => 'Planificado', 'estado_administrativo' => 'Activo', 'estado_proceso' => 'Borrador', 'usuario_id' => $usuario->id]);
    }

    private function objetivos(User $usuario): array
    {
        $plan = app(PlanService::class)->crear(['nombre' => 'Plan auditoría', 'periodo_inicio' => 2026, 'periodo_fin' => 2030], $usuario);
        $agenda = AgendaOds::create(['nombre' => 'Agenda auditoría', 'periodo_inicio' => 2031, 'periodo_fin' => 2035, 'estado' => 'Activo']);
        $ods = Ods::create(['agenda_id' => $agenda->id, 'codigo' => 'ODS-01', 'nombre' => 'ODS auditoría', 'descripcion' => 'Prueba', 'estado' => 'Activo']);
        $pnd = Pnd::create(['nombre' => 'PND auditoría', 'periodo_inicio' => 2026, 'periodo_fin' => 2030, 'estado' => 'Activo']);
        $eje = PndEje::create(['pnd_id' => $pnd->id, 'numero' => 1, 'nombre' => 'Eje', 'estado' => 'Activo']);
        $nacional = PndObjetivo::create(['pnd_eje_id' => $eje->id, 'numero' => 1, 'nombre' => 'Nacional', 'estado' => 'Activo']);
        $objetivos = [];
        foreach ([1, 2] as $numero) {
            $objetivos[] = Objetivo::create(['plan_id' => $plan->id, 'ods_id' => $ods->id, 'pnd_id' => $nacional->id,
                'codigo' => 'OEI-0'.$numero, 'nombre' => 'Objetivo '.$numero, 'estado' => 'Activo', 'usuario_id' => $usuario->id]);
        }
        return $objetivos;
    }

    private function indicador(Objetivo $objetivo, User $usuario): Indicador
    {
        $meta = Meta::create(['objetivo_id' => $objetivo->id, 'codigo' => 'META-01', 'nombre' => 'Meta auditoría',
            'linea_base' => 0, 'valor_meta' => 100, 'unidad_medida' => 'Porcentaje', 'periodo_inicio' => 2026,
            'periodo_fin' => 2030, 'responsable_id' => $usuario->id, 'estado' => 'Activo', 'usuario_id' => $usuario->id]);
        return Indicador::create(['meta_id' => $meta->id, 'codigo' => 'IND-01', 'nombre' => 'Indicador auditoría', 'tipo' => 'Gestión',
            'formula' => 'A/B', 'unidad_medida' => 'Porcentaje', 'frecuencia' => 'Mensual', 'responsable_id' => $usuario->id,
            'estado' => 'Activo', 'usuario_id' => $usuario->id]);
    }

    private function datosPresupuesto(Proyecto $proyecto): array
    {
        return ['proyecto_id' => $proyecto->id, 'anio' => 2027, 'periodo' => 'Primer trimestre', 'fecha_corte' => '2027-03-31',
            'monto_programado' => 10000, 'presupuesto_vigente' => 12000, 'monto_ejecutado' => 8000, 'estado' => 'Borrador'];
    }

    public function test_registra_creacion_edicion_y_estado_de_programas(): void
    {
        $usuario = $this->ingresar();
        $programa = $this->programa($usuario);
        $evento = $this->eventos($programa)->where('accion', 'crear')->sole();
        $this->assertEquals($usuario->id, $evento->usuario_id);
        $this->assertEquals($usuario->entidad_id, $evento->entidad_id);
        $this->assertSame('programas', $evento->modulo);
        $programa->update(['nombre' => 'Programa actualizado']);
        $this->assertSame(['nombre' => 'Programa actualizado'], $this->eventos($programa)->where('accion', 'editar')->sole()->valores_nuevos);
        app(ProgramaService::class)->actualizarEstado($usuario, $programa->id, false);
        $this->assertSame(['estado' => 'Inactivo'], $this->eventos($programa)->where('accion', 'cambiar_estado')->sole()->valores_nuevos);
        app(ProgramaService::class)->actualizarEstadoProceso($usuario, $programa->id, 'En revisión');
        $this->assertSame(['estado_proceso' => 'En revisión'], $this->eventos($programa)->where('accion', 'cambiar_estado_proceso')->sole()->valores_nuevos);
    }

    public function test_registra_vinculacion_y_desvinculacion_sin_duplicados(): void
    {
        $usuario = $this->ingresar();
        [$a, $b] = $this->objetivos($usuario);
        $programa = app(ProgramaService::class)->crear($usuario, ['nombre' => 'Programa con objetivos', 'periodo_inicio' => 2026,
            'periodo_fin' => 2030, 'responsable_id' => $usuario->id, 'objetivos' => [$a->id]]);
        $repo = app(ProgramaRepositoryInterface::class);
        $repo->sincronizarObjetivos($programa, [$b->id]);
        $repo->sincronizarObjetivos($programa, [$b->id]);
        $this->assertEquals(2, $this->eventos($programa)->where('accion', 'vincular_objetivo')->count());
        $this->assertSame(['objetivo_id' => $a->id], $this->eventos($programa)->where('accion', 'desvincular_objetivo')->sole()->valores_anteriores);
        $this->assertEquals([$b->id], $programa->objetivos()->pluck('objetivos.id')->all());
    }

    public function test_registra_montos_y_estados_de_proyectos(): void
    {
        $usuario = $this->ingresar();
        $proyecto = $this->proyecto($this->programa($usuario), $usuario);
        $this->assertEquals($usuario->entidad_id, $this->eventos($proyecto)->where('accion', 'crear')->sole()->entidad_id);
        $proyecto->update(['presupuesto_aprobado' => 300000]);
        $evento = $this->eventos($proyecto)->where('accion', 'editar')->sole();
        $this->assertEquals(250000, $evento->valores_anteriores['presupuesto_aprobado']);
        $this->assertEquals(300000, $evento->valores_nuevos['presupuesto_aprobado']);
        $proyecto->update(['estado_administrativo' => 'Inactivo']);
        $this->assertSame(['estado_administrativo' => 'Inactivo'], $this->eventos($proyecto)->where('accion', 'cambiar_estado_administrativo')->sole()->valores_nuevos);
        $proyecto->update(['estado_proceso' => 'En revisión']);
        $this->assertSame(['estado_proceso' => 'En revisión'], $this->eventos($proyecto)->where('accion', 'cambiar_estado_proceso')->sole()->valores_nuevos);
    }

    public function test_registra_avance_valores_y_cierre(): void
    {
        $usuario = $this->ingresar();
        [$objetivo] = $this->objetivos($usuario);
        $indicador = $this->indicador($objetivo, $usuario);
        $programa = $this->programa($usuario);
        app(ProgramaRepositoryInterface::class)->sincronizarObjetivos($programa, [$objetivo->id]);
        $proyecto = $this->proyecto($programa, $usuario);
        $datos = ['proyecto_id' => $proyecto->id, 'indicador_id' => $indicador->id, 'anio' => 2027, 'periodo' => 'Primer trimestre',
            'fecha_corte' => '2027-03-31', 'valor_programado' => 100, 'valor_ejecutado' => 70, 'estado' => 'Borrador'];
        $servicio = app(AvanceService::class);
        $avance = $servicio->crear($usuario, $datos);
        $this->assertEquals($usuario->entidad_id, $this->eventos($avance)->where('accion', 'crear')->sole()->entidad_id);
        $datos['valor_ejecutado'] = 85;
        $servicio->actualizar($usuario, $avance->id, $datos);
        $evento = $this->eventos($avance)->where('accion', 'editar')->sole();
        $this->assertEquals(70, $evento->valores_anteriores['valor_ejecutado']);
        $this->assertEquals(85, $evento->valores_nuevos['valor_ejecutado']);
        $servicio->actualizar($usuario, $avance->id, [...$datos, 'estado' => 'Cerrado']);
        $this->assertSame('Cerrado', $this->eventos($avance)->where('accion', 'cerrar')->sole()->valores_nuevos['estado']);
    }

    public function test_registra_presupuesto_ejecucion_cierre_y_reapertura(): void
    {
        $usuario = $this->ingresar();
        $proyecto = $this->proyecto($this->programa($usuario), $usuario);
        $datos = $this->datosPresupuesto($proyecto);
        $servicio = app(PresupuestoService::class);
        $presupuesto = $servicio->crear($usuario, $datos);
        $this->assertEquals($usuario->entidad_id, $this->eventos($presupuesto)->where('accion', 'crear')->sole()->entidad_id);
        $datos['monto_ejecutado'] = 9500;
        $servicio->actualizar($usuario, $presupuesto->id, $datos);
        $evento = $this->eventos($presupuesto)->where('accion', 'editar')->sole();
        $this->assertEquals(8000, $evento->valores_anteriores['monto_ejecutado']);
        $this->assertEquals(9500, $evento->valores_nuevos['monto_ejecutado']);
        $servicio->actualizar($usuario, $presupuesto->id, [...$datos, 'estado' => 'Cerrado']);
        $this->assertSame('Cerrado', $this->eventos($presupuesto)->where('accion', 'cerrar')->sole()->valores_nuevos['estado']);
        $servicio->reabrir($usuario, $presupuesto->id);
        $evento = $this->eventos($presupuesto)->where('accion', 'reabrir')->sole();
        $this->assertSame('Cerrado', $evento->valores_anteriores['estado']);
        $this->assertSame('Borrador', $evento->valores_nuevos['estado']);
    }

    public function test_no_registra_edicion_sin_cambios_de_negocio(): void
    {
        $usuario = $this->ingresar();
        $programa = $this->programa($usuario);
        $programa->update(['nombre' => $programa->nombre]);
        $this->assertEquals(1, $this->eventos($programa)->count());
        $proyecto = $this->proyecto($programa, $usuario);
        $datos = $this->datosPresupuesto($proyecto);
        $servicio = app(PresupuestoService::class);
        $presupuesto = $servicio->crear($usuario, $datos);
        $servicio->actualizar($usuario, $presupuesto->id, $datos);
        $this->assertEquals(1, $this->eventos($presupuesto)->count());
    }

    public function test_revierte_monto_si_falla_auditoria(): void
    {
        $usuario = $this->ingresar();
        $proyecto = $this->proyecto($this->programa($usuario), $usuario);
        $this->mock(AuditoriaService::class, function ($mock) {
            $mock->shouldReceive('registrar')->once()->andThrow(new RuntimeException('Fallo simulado'));
        });
        try {
            $proyecto->update(['presupuesto_aprobado' => 999999]);
            $this->fail('Se esperaba fallo de auditoría.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado', $e->getMessage());
        }
        $this->assertEquals(250000, $proyecto->fresh()->presupuesto_aprobado);
        $this->assertEquals(1, $this->eventos($proyecto)->count());
    }

    public function test_revierte_vinculacion_si_falla_auditoria(): void
    {
        $usuario = $this->ingresar();
        [$a, $b] = $this->objetivos($usuario);
        $programa = $this->programa($usuario);
        $repo = app(ProgramaRepositoryInterface::class);
        $repo->sincronizarObjetivos($programa, [$a->id]);
        $this->mock(AuditoriaService::class, function ($mock) {
            $mock->shouldReceive('registrar')->once()->andThrow(new RuntimeException('Fallo simulado'));
        });
        try {
            $repo->sincronizarObjetivos($programa, [$b->id]);
            $this->fail('Se esperaba fallo de auditoría.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado', $e->getMessage());
        }
        $this->assertEquals([$a->id], $programa->objetivos()->pluck('objetivos.id')->all());
        $this->assertEquals(2, $this->eventos($programa)->count());
    }

    public function test_no_permite_trasladar_programa_entre_entidades(): void
    {
        $usuario = $this->ingresar();
        $programa = $this->programa($usuario);
        $otra = Entidad::factory()->create();
        try {
            $programa->update(['entidad_id' => $otra->id]);
            $this->fail('Se esperaba rechazo del traslado.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('entidades', $e->getMessage());
        }
        $this->assertEquals($usuario->entidad_id, $programa->fresh()->entidad_id);
        $this->assertEquals(1, $this->eventos($programa)->count());
    }

    public function test_no_atribuye_operaciones_sin_sesion(): void
    {
        $usuario = User::factory()->create();
        $programa = $this->programa($usuario);
        $this->assertEquals(0, $this->eventos($programa)->count());
    }
}
