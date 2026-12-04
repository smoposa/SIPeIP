<?php

namespace App\Services;

use App\Models\{AgendaOds, Ods, OdsMeta, Pnd, PndEje, PndObjetivo, PndPolitica, PndEstrategia, PndMeta, Macrosector, Sector, Subsector, Plan, Objetivo, Meta, Indicador, User, Programa, Proyecto, Avance, Presupuesto};
use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditoriaPlanificacionService
{
    private const MODULOS = [
        AgendaOds::class => 'ods', Ods::class => 'ods', OdsMeta::class => 'ods',
        Pnd::class => 'pnd', PndEje::class => 'pnd', PndObjetivo::class => 'pnd',
        PndPolitica::class => 'pnd', PndEstrategia::class => 'pnd', PndMeta::class => 'pnd',
        Macrosector::class => 'clasificacion_inversion', Sector::class => 'clasificacion_inversion', Subsector::class => 'clasificacion_inversion',
        Plan::class => 'planes', Objetivo::class => 'objetivos', Meta::class => 'metas', Indicador::class => 'indicadores',
        Programa::class => 'programas', Proyecto::class => 'proyectos',
        Avance::class => 'avances', Presupuesto::class => 'presupuestos',
    ];

    public function __construct(private readonly AuditoriaService $auditoriaService) {}

    public function registrarCambio(User $actor, ?Model $anterior, Model $nuevo): void
    {
        $antes = $anterior ? $this->valores($anterior) : null;
        $despues = $this->valores($nuevo);
        $entidadId = $this->entidad($nuevo);

        if ($anterior !== null) {
            if ($this->entidad($anterior) !== $entidadId) {
                throw new LogicException('No se permite trasladar un registro de planificación entre entidades.');
            }

            $cambiosAntes = [];
            $cambiosDespues = [];
            foreach ($despues as $campo => $valor) {
                if ($campo === 'updated_by' && ($nuevo instanceof Avance || $nuevo instanceof Presupuesto)) {
                    continue; // El autor ya se conserva en usuario_id de auditoría.
                }
                if (($antes[$campo] ?? null) !== $valor) {
                    $cambiosAntes[$campo] = $antes[$campo] ?? null;
                    $cambiosDespues[$campo] = $valor;
                }
            }
            if ($cambiosDespues === []) {
                return;
            }
            $antes = $cambiosAntes;
            $despues = $cambiosDespues;
        }

        $accion = $anterior === null ? 'crear' : 'editar';
        if ($anterior !== null) {
            $campos = array_keys($despues);
            if ($campos === ['estado']) {
                $accion = 'cambiar_estado';
            } elseif ($campos === ['estado_administrativo']) {
                $accion = 'cambiar_estado_administrativo';
            } elseif ($campos === ['estado_proceso']) {
                $accion = 'cambiar_estado_proceso';
            }
            if (($nuevo instanceof Avance || $nuevo instanceof Presupuesto) && isset($despues['estado'])) {
                if ($despues['estado'] === 'Cerrado') {
                    $accion = 'cerrar';
                } elseif (($antes['estado'] ?? null) === 'Cerrado' && $despues['estado'] === 'Borrador') {
                    $accion = 'reabrir';
                }
            }
        }
        $this->registrar($actor, $nuevo, $entidadId, $accion, $antes, $despues);
    }

    public function registrarEliminacion(User $actor, Model $anterior): void
    {
        $this->registrar($actor, $anterior, $this->entidad($anterior), 'eliminar', $this->valores($anterior), null);
    }

    private function valores(Model $modelo): array
    {
        // Los modelos revisados declaran explícitamente sus campos de negocio.
        // No registrar timestamps técnicos ni datos de credenciales.
        return array_intersect_key($modelo->getAttributes(), array_flip($modelo->getFillable()));
    }

    private function entidad(Model $modelo): ?int
    {
        // La entidad se obtiene del registro, no de la sesión.
        if ($modelo instanceof Programa || $modelo instanceof Proyecto || $modelo instanceof Avance || $modelo instanceof Presupuesto) {
            $entidadId = (int) $modelo->entidad_id;
            if (!$entidadId) {
                throw new LogicException('El registro de inversión no tiene entidad propietaria.');
            }
            if ($modelo instanceof Proyecto && (int) $modelo->programa()->firstOrFail()->entidad_id !== $entidadId) {
                throw new LogicException('El proyecto y su programa deben pertenecer a la misma entidad.');
            }
            if (($modelo instanceof Avance || $modelo instanceof Presupuesto) && (int) $modelo->proyecto()->firstOrFail()->entidad_id !== $entidadId) {
                throw new LogicException('El seguimiento y su proyecto deben pertenecer a la misma entidad.');
            }
            return $entidadId;
        }
        $plan = match (true) {
            $modelo instanceof Plan => $modelo,
            $modelo instanceof Objetivo => $modelo->plan()->firstOrFail(),
            $modelo instanceof Meta => $modelo->objetivo()->firstOrFail()->plan()->firstOrFail(),
            $modelo instanceof Indicador => $modelo->meta()->firstOrFail()->objetivo()->firstOrFail()->plan()->firstOrFail(),
            default => null,
        };
        if ($plan === null) {
            return null; // Catálogos de alcance nacional.
        }
        if (!$plan->entidad_id) {
            throw new LogicException('El registro institucional no tiene una entidad propietaria.');
        }
        return (int) $plan->entidad_id;
    }

    private function registrar(User $actor, Model $modelo, ?int $entidadId, string $accion, ?array $antes, ?array $despues): void
    {
        $tipo = class_basename($modelo);
        $modulo = self::MODULOS[$modelo::class] ?? throw new LogicException('Modelo no habilitado para auditoría.');
        $descripcion = match ($accion) {
            'crear' => 'Creación de registro',
            'editar' => 'Actualización de registro',
            'cambiar_estado' => 'Cambio de estado del registro',
            'eliminar' => 'Eliminación de registro',
            'cambiar_estado_administrativo' => 'Cambio de estado administrativo',
            'cambiar_estado_proceso' => 'Cambio de estado del proceso',
            'cerrar' => 'Cierre del registro de seguimiento',
            'reabrir' => 'Reapertura del registro de seguimiento',
        };
        $this->auditoriaService->registrar(
            modulo: $modulo,
            accion: $accion,
            descripcion: $descripcion . ': ' . $tipo . '.',
            usuario: $actor,
            entidadId: $entidadId,
            recursoTipo: $tipo,
            recursoId: $modelo->getKey(),
            valoresAnteriores: $antes,
            valoresNuevos: $despues,
            camposPermitidos: $modelo->getFillable()
        );
    }
}
