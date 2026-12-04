<?php

namespace Tests\Feature;

use App\Models\{AgendaOds, Auditoria, Entidad, Indicador, Meta, Objetivo, Ods, Pnd, PndEje, PndObjetivo, Plan, Rol, User};
use App\Services\{AuditoriaService, CatalogoService, IndicadorService, MetaService, PlanService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AuditoriaPlanificacionTest extends TestCase
{
    use RefreshDatabase;

    private function ingresar(): User
    {
        $rol = Rol::factory()->create(['codigo' => 'ADMIN_SISTEMA']);
        $this->asignarPermisosRol($rol);
        $usuario = User::factory()->create(['rol_id' => $rol->id]);
        $this->actingAs($usuario);
        return $usuario;
    }

    private function eventos($modelo)
    {
        return Auditoria::query()->where('recurso_tipo', class_basename($modelo))
            ->where('recurso_id', (string) $modelo->getKey());
    }

    private function agenda(): AgendaOds
    {
        return AgendaOds::create(['nombre' => 'Agenda auditoría', 'periodo_inicio' => 2031,
            'periodo_fin' => 2035, 'descripcion' => 'Descripción inicial', 'estado' => 'Activo']);
    }

    private function plan(User $usuario): Plan
    {
        return app(PlanService::class)->crear(['nombre' => 'Plan de auditoría',
            'periodo_inicio' => 2026, 'periodo_fin' => 2030, 'descripcion' => 'Prueba'], $usuario);
    }

    private function objetivo(Plan $plan, User $usuario): Objetivo
    {
        $agenda = $this->agenda();
        $ods = Ods::create(['agenda_id' => $agenda->id, 'codigo' => 'ODS-01', 'nombre' => 'ODS de prueba', 'descripcion' => 'Prueba', 'estado' => 'Activo']);
        $pnd = Pnd::create(['nombre' => 'PND de prueba', 'periodo_inicio' => 2026, 'periodo_fin' => 2030, 'estado' => 'Activo']);
        $eje = PndEje::create(['pnd_id' => $pnd->id, 'numero' => 1, 'nombre' => 'Eje', 'estado' => 'Activo']);
        $nacional = PndObjetivo::create(['pnd_eje_id' => $eje->id, 'numero' => 1, 'nombre' => 'Objetivo nacional', 'estado' => 'Activo']);
        return Objetivo::create(['plan_id' => $plan->id, 'ods_id' => $ods->id, 'pnd_id' => $nacional->id,
            'codigo' => 'OEI-01', 'nombre' => 'Objetivo institucional', 'estado' => 'Activo', 'usuario_id' => $usuario->id]);
    }

    public function test_registra_creacion_edicion_y_estado_de_todos_los_catalogos(): void
    {
        $usuario = $this->ingresar();
        $registros = [];
        $servicio = app(CatalogoService::class);
        $this->assertCount(12, config('catalogos'));
        foreach (config('catalogos') as $recurso => $definicion) {
            $datos = [];
            foreach ($definicion['campos'] as $campo => $configuracion) {
                $datos[$campo] = match ($campo) {
                    'codigo' => 'TEST-01', 'numero' => 1, 'periodo_inicio' => 2026,
                    'periodo_fin' => 2030, 'estado' => 'Activo', default => 'Registro de prueba',
                };
            }
            if (isset($definicion['padre'])) {
                $datos[$definicion['padre']['campo']] = $registros[$definicion['padre']['recurso']]->id;
            }
            $this->post(route('catalogos.gestion.store', $recurso), $datos)->assertSessionHasNoErrors()->assertRedirect();
            $modelo = $definicion['modelo'];
            $registro = $registros[$recurso] = $modelo::query()->latest('id')->firstOrFail();
            $creacion = $this->eventos($registro)->where('accion', 'crear')->sole();
            $this->assertEquals($usuario->id, $creacion->usuario_id);
            $this->assertSame($definicion['modulo'], $creacion->modulo);
            $this->assertNull($creacion->entidad_id);
            $campo = isset($definicion['campos']['nombre']) ? 'nombre' : 'descripcion';
            $datos[$campo] = 'Texto actualizado';
            $this->put(route('catalogos.gestion.update', [$recurso, $registro->id]), $datos)->assertSessionHasNoErrors()->assertRedirect();
            $edicion = $this->eventos($registro)->where('accion', 'editar')->sole();
            $this->assertSame([$campo => 'Registro de prueba'], $edicion->valores_anteriores);
            $this->assertSame([$campo => 'Texto actualizado'], $edicion->valores_nuevos);
        }
        foreach ($registros as $recurso => $registro) {
            $servicio->cambiarEstado($recurso, $registro->id, 'Inactivo');
            $estado = $this->eventos($registro)->where('accion', 'cambiar_estado')->sole();
            $this->assertSame(['estado' => 'Activo'], $estado->valores_anteriores);
            $this->assertSame(['estado' => 'Inactivo'], $estado->valores_nuevos);
            $this->assertEquals(3, $this->eventos($registro)->count());
        }
    }

    public function test_panel_ods_registra_una_sola_evidencia(): void
    {
        $usuario = $this->ingresar();
        $this->post(route('ods.agendas.store'), ['nombre' => 'Agenda panel', 'periodo_inicio' => 2031,
            'periodo_fin' => 2035, 'descripcion' => 'Prueba'])->assertSessionHasNoErrors()->assertRedirect();
        $agenda = AgendaOds::where('nombre', 'Agenda panel')->firstOrFail();
        $evento = $this->eventos($agenda)->sole();
        $this->assertSame('crear', $evento->accion);
        $this->assertEquals($usuario->id, $evento->usuario_id);
    }

    public function test_registra_plan_institucional_y_su_entidad(): void
    {
        $usuario = $this->ingresar();
        $this->post(route('planes.store'), ['nombre' => 'Plan de auditoría', 'periodo_inicio' => 2026,
            'periodo_fin' => 2030, 'descripcion' => 'Prueba'])->assertSessionHasNoErrors()->assertRedirect();
        $plan = Plan::where('nombre', 'Plan de auditoría')->firstOrFail();
        $evento = $this->eventos($plan)->sole();
        $this->assertEquals($usuario->entidad_id, $evento->entidad_id);
        $this->assertEquals($usuario->id, $evento->usuario_id);
        $this->assertSame('planes', $evento->modulo);
        $plan->update(['nombre' => 'Plan actualizado']);
        $edicion = $this->eventos($plan)->where('accion', 'editar')->sole();
        $this->assertSame(['nombre' => 'Plan de auditoría'], $edicion->valores_anteriores);
        $this->assertSame(['nombre' => 'Plan actualizado'], $edicion->valores_nuevos);
        app(PlanService::class)->cambiarEstadoAdministrativo($plan->id, false, $usuario);
        $this->assertSame(['estado' => 'Inactivo'], $this->eventos($plan)->where('accion', 'cambiar_estado')->sole()->valores_nuevos);
    }

    public function test_objetivo_meta_e_indicador_heredan_la_entidad_del_plan(): void
    {
        $usuario = $this->ingresar();
        $plan = $this->plan($usuario);
        $objetivo = $this->objetivo($plan, $usuario);
        $meta = app(MetaService::class)->crear(['plan_id' => $plan->id, 'objetivo_id' => $objetivo->id,
            'nombre' => 'Meta de prueba', 'descripcion' => 'Prueba', 'linea_base' => 0, 'valor_meta' => 100,
            'unidad_medida' => 'Porcentaje', 'periodo_inicio' => 2026, 'periodo_fin' => 2030,
            'responsable_id' => $usuario->id], $usuario);
        $indicador = app(IndicadorService::class)->crear(['plan_id' => $plan->id, 'objetivo_id' => $objetivo->id,
            'meta_id' => $meta->id, 'nombre' => 'Indicador de prueba', 'tipo' => 'Gestión',
            'formula' => 'A/B', 'unidad_medida' => 'Porcentaje', 'frecuencia' => 'Mensual',
            'responsable_id' => $usuario->id], $usuario);
        foreach ([$objetivo, $meta, $indicador] as $registro) {
            $evento = $this->eventos($registro)->where('accion', 'crear')->sole();
            $this->assertEquals($plan->entidad_id, $evento->entidad_id);
            $registro->update(['nombre' => 'Nombre actualizado']);
            $this->assertSame(['nombre' => 'Nombre actualizado'], $this->eventos($registro)->where('accion', 'editar')->sole()->valores_nuevos);
            $registro->update(['estado' => 'Inactivo']);
            $this->assertSame(['estado' => 'Inactivo'], $this->eventos($registro)->where('accion', 'cambiar_estado')->sole()->valores_nuevos);
        }
    }

    public function test_no_registra_cambios_inexistentes(): void
    {
        $this->ingresar();
        $agenda = $this->agenda();
        $agenda->update(['nombre' => $agenda->nombre]);
        $this->assertEquals(1, $this->eventos($agenda)->count());
    }

    public function test_revierte_edicion_si_falla_auditoria(): void
    {
        $this->ingresar();
        $agenda = $this->agenda();
        $this->mock(AuditoriaService::class, function ($mock) {
            $mock->shouldReceive('registrar')->once()->andThrow(new RuntimeException('Fallo simulado'));
        });
        try {
            $agenda->update(['nombre' => 'Cambio que debe revertirse']);
            $this->fail('Se esperaba un fallo de auditoría.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado', $e->getMessage());
        }
        $this->assertSame('Agenda auditoría', $agenda->fresh()->nombre);
        $this->assertEquals(1, $this->eventos($agenda)->count());
    }

    public function test_no_atribuye_registros_sin_sesion_autenticada(): void
    {
        $agenda = $this->agenda();
        $this->assertEquals(0, $this->eventos($agenda)->count());
    }

    public function test_auditoria_institucional_no_se_mezcla_con_otras_entidades(): void
    {
        $usuario = $this->ingresar();
        $plan = $this->plan($usuario);
        $otro = User::factory()->create(['entidad_id' => Entidad::factory()->create()->id]);
        $this->actingAs($otro);
        $otroPlan = $this->plan($otro);
        $this->assertEquals($usuario->entidad_id, $this->eventos($plan)->sole()->entidad_id);
        $this->assertEquals($otro->entidad_id, $this->eventos($otroPlan)->sole()->entidad_id);
        $this->assertNotEquals($this->eventos($plan)->sole()->entidad_id, $this->eventos($otroPlan)->sole()->entidad_id);
    }
}
