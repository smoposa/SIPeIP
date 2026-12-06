<?php

namespace App\Services;

use App\Models\Avance;
use App\Models\Indicador;
use App\Models\Meta;
use App\Models\Objetivo;
use App\Models\Plan;
use App\Models\Presupuesto;
use App\Models\Programa;
use App\Models\Proyecto;
use App\Models\User;

class DashboardService
{
    /**
     * Información disponible para el dashboard.
     */
    public function datos(User $usuario): array
    {
        $perfil = $this->obtenerPerfil($usuario);

        return [
            'usuario' => $usuario,
            'perfil' => $perfil,
            'tarjetas' => $this->obtenerIndicadores($usuario, $perfil),
            'graficos' => $this->obtenerGraficos($usuario, $perfil),
            'recientes' => $this->obtenerRecientes($usuario, $perfil),
        ];
    }


    /* =====================================================
       PERFIL DEL DASHBOARD
    ====================================================== */

    private function obtenerPerfil(User $usuario): string
    {
        return match ($usuario->rol?->codigo) {
            'ADMIN_SISTEMA',
            'ADMIN_GLOBAL' => 'administracion',

            'ANALISTA_PLANIFICACION' => 'planificacion',

            'ANALISTA_INVERSION' => 'inversion',

            default => 'consulta',
        };
    }


    /* =====================================================
       INDICADORES PRINCIPALES
    ====================================================== */

    private function obtenerIndicadores(
        User $usuario,
        string $perfil
    ): array {
        $entidadId = $usuario->entidad_id;

        if ($entidadId === null) {
            return [];
        }

        $modulos = match ($perfil) {
            'administracion' => [
                'usuarios',
                'planes',
                'proyectos',
                'presupuestos',
            ],

            'planificacion' => [
                'planes',
                'objetivos',
                'metas',
                'indicadores',
            ],

            'inversion' => [
                'programas',
                'proyectos',
                'avances',
                'presupuestos',
            ],

            default => [
                'planes',
                'proyectos',
                'metas',
                'indicadores',
                'programas',
                'avances',
                'presupuestos',
                'objetivos',
                'usuarios',
            ],
        };

        $tarjetas = [];

        foreach ($modulos as $modulo) {

            if (!puedeVer($modulo)) {
                continue;
            }

            $tarjetas[] = $this->obtenerIndicador(
                $modulo,
                $entidadId
            );

            if (count($tarjetas) === 4) {
                break;
            }
        }

        return $tarjetas;
    }


    /**
     * Consultar un indicador dentro de la entidad.
     */
    private function obtenerIndicador(
        string $modulo,
        int $entidadId
    ): array {
        [$nombre, $ruta, $icono, $total] = match ($modulo) {

            'usuarios' => [
                'Usuarios de la entidad',
                'usuarios.index',
                'bi-people',
                User::where('entidad_id', $entidadId)->count(),
            ],

            'planes' => [
                'Planes institucionales',
                'planes.listar',
                'bi-journal-text',
                Plan::where('entidad_id', $entidadId)->count(),
            ],

            'objetivos' => [
                'Objetivos estratégicos',
                'objetivos.listar',
                'bi-bullseye',
                Objetivo::whereHas(
                    'plan',
                    fn ($query) => $query->where(
                        'entidad_id',
                        $entidadId
                    )
                )->count(),
            ],

            'metas' => [
                'Metas institucionales',
                'metas.listar',
                'bi-flag',
                Meta::whereHas(
                    'objetivo.plan',
                    fn ($query) => $query->where(
                        'entidad_id',
                        $entidadId
                    )
                )->count(),
            ],

            'indicadores' => [
                'Indicadores',
                'indicadores.listar',
                'bi-graph-up',
                Indicador::whereHas(
                    'meta.objetivo.plan',
                    fn ($query) => $query->where(
                        'entidad_id',
                        $entidadId
                    )
                )->count(),
            ],

            'programas' => [
                'Programas de inversión',
                'programas.listar',
                'bi-diagram-3',
                Programa::where('entidad_id', $entidadId)->count(),
            ],

            'proyectos' => [
                'Proyectos de inversión',
                'proyectos.listar',
                'bi-building',
                Proyecto::where('entidad_id', $entidadId)->count(),
            ],

            'avances' => [
                'Registros de avance',
                'avances.listar',
                'bi-clipboard-check',
                Avance::where('entidad_id', $entidadId)->count(),
            ],

            'presupuestos' => [
                'Registros presupuestarios',
                'presupuestos.listar',
                'bi-cash-stack',
                Presupuesto::where('entidad_id', $entidadId)->count(),
            ],
        };

        return compact('nombre', 'ruta', 'icono', 'total');
    }


    /* =====================================================
       GRÁFICOS ESTADÍSTICOS
    ====================================================== */

    private function obtenerGraficos(
        User $usuario,
        string $perfil
    ): array {
        $entidadId = $usuario->entidad_id;

        if ($entidadId === null) {
            return [];
        }

        $graficos = [];

        if (
            $perfil === 'administracion'
            && puedeVer('usuarios')
        ) {
            $graficos[] = $this->obtenerDistribucion(
                User::where('entidad_id', $entidadId),
                'estado',
                'Estado de usuarios',
                'Usuarios de la entidad'
            );
        }

        if (
            $perfil !== 'inversion'
            && puedeVer('planes')
        ) {
            $graficos[] = $this->obtenerDistribucion(
                Plan::where('entidad_id', $entidadId),
                'estado_proceso',
                'Estado de planes',
                'Planes institucionales'
            );
        }

        if (
            $perfil !== 'planificacion'
            && puedeVer('proyectos')
        ) {
            $graficos[] = $this->obtenerDistribucion(
                Proyecto::where('entidad_id', $entidadId),
                'estado_proceso',
                'Estado de proyectos',
                'Proyectos de inversión'
            );
        }

        if (
            $perfil === 'inversion'
            && puedeVer('presupuestos')
        ) {
            $graficos[] = $this->obtenerDistribucion(
                Presupuesto::where('entidad_id', $entidadId),
                'estado',
                'Estado de registros presupuestarios',
                'Registros presupuestarios'
            );
        }

        return array_slice($graficos, 0, 2);
    }


    /**
     * Agrupar registros por su estado real.
     */
    private function obtenerDistribucion(
        $consulta,
        string $campo,
        string $titulo,
        string $descripcion
    ): array {
        $registros = $consulta
            ->selectRaw("{$campo}, COUNT(*) as total")
            ->groupBy($campo)
            ->orderBy($campo)
            ->get();

        $total = (int) $registros->sum('total');

        $datos = [];
        $segmentos = [];
        $inicio = 0;

        foreach ($registros as $registro) {

            $cantidad = (int) $registro->total;

            $porcentaje = $total > 0
                ? ($cantidad / $total) * 100
                : 0;

            $color = $this->obtenerColorEstado($registro->{$campo});

            $fin = $inicio + $porcentaje;

            $datos[] = [
                'nombre' => $registro->{$campo} ?? 'Sin estado',
                'total' => $cantidad,
                'porcentaje' => round($porcentaje, 1),
                'color' => $color,
            ];

            $segmentos[] = "{$color} {$inicio}% {$fin}%";

            $inicio = $fin;
        }

        $gradiente = $total > 0
            ? 'conic-gradient(' . implode(', ', $segmentos) . ')'
            : '#E5E7EB';

        return compact(
            'titulo',
            'descripcion',
            'total',
            'datos',
            'gradiente'
        );
    }


    /**
     * Obtener el color correspondiente al estado del registro.
     */
    private function obtenerColorEstado(?string $estado): string
    {
        $estado = \Illuminate\Support\Str::of($estado ?? '')
            ->ascii()
            ->lower()
            ->replace('_', ' ')
            ->trim()
            ->toString();

        return match ($estado) {
            'activo',
            'aprobado',
            'completado',
            'finalizado',
            'ejecutado' => '#16A34A',

            'en ejecucion',
            'en proceso' => '#024687',

            'pendiente',
            'en revision',
            'observado' => '#D97706',

            'rechazado',
            'cancelado',
            'anulado' => '#DC2626',

            '',
            'inactivo',
            'borrador',
            'sin estado' => '#9CA3AF',

            default => '#6489AD',
        };
    }


    /* =====================================================
       REGISTROS RECIENTES
    ====================================================== */

    private function obtenerRecientes(
        User $usuario,
        string $perfil
    ): array {
        $entidadId = $usuario->entidad_id;

        if ($entidadId === null) {
            return [];
        }

        if (
            $perfil === 'administracion'
            && puedeVer('usuarios')
        ) {
            return User::where('entidad_id', $entidadId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn ($registro) => [
                    'nombre' => trim(
                        ($registro->nombres ?? '') . ' ' .
                        ($registro->apellidos ?? '')
                    ) ?: $registro->name,
                    'descripcion' => 'Usuario registrado',
                    'icono' => 'bi-person',
                    'fecha' => $registro->created_at,
                    'ruta' => route('usuarios.index'),
                ])
                ->all();
        }

        if (
            $perfil !== 'planificacion'
            && puedeVer('proyectos')
        ) {
            return Proyecto::where('entidad_id', $entidadId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn ($registro) => [
                    'nombre' => $registro->nombre,
                    'descripcion' => 'Proyecto · ' . $registro->codigo,
                    'icono' => 'bi-building',
                    'fecha' => $registro->created_at,
                    'ruta' => route(
                        'proyectos.detalle',
                        $registro->id
                    ),
                ])
                ->all();
        }

        if (puedeVer('planes')) {
            return Plan::where('entidad_id', $entidadId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn ($registro) => [
                    'nombre' => $registro->nombre,
                    'descripcion' => 'Plan · ' . $registro->codigo,
                    'icono' => 'bi-journal-text',
                    'fecha' => $registro->created_at,
                    'ruta' => route(
                        'planes.detalle',
                        $registro->id
                    ),
                ])
                ->all();
        }

        return [];
    }
}
