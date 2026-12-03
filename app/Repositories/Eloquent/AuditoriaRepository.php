<?php

namespace App\Repositories\Eloquent;

use App\Models\Auditoria;
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AuditoriaRepository implements AuditoriaRepositoryInterface
{
    /**
     * Registrar una actividad de auditoría.
     */
    public function registrar(array $datos): Auditoria
    {
        return Auditoria::create($datos);
    }

    /**
     * Consultar registros de auditoría paginados.
     */
    public function obtenerPaginados(
        ?int $entidadId,
        bool $alcanceGlobal = false,
        array $filtros = [],
        int $porPagina = 7
    ): LengthAwarePaginator {

        $porPagina = in_array($porPagina, [7, 10, 15], true)
            ? $porPagina
            : 7;

        return $this->consultaPorAlcance(
            $entidadId,
            $alcanceGlobal
        )
            ->when(
                !empty($filtros['modulo']),
                fn ($query) => $query->where(
                    'modulo',
                    $filtros['modulo']
                )
            )
            ->when(
                !empty($filtros['accion']),
                fn ($query) => $query->where(
                    'accion',
                    $filtros['accion']
                )
            )
            ->when(
                !empty($filtros['resultado']),
                fn ($query) => $query->where(
                    'resultado',
                    $filtros['resultado']
                )
            )
            ->when(
                !empty($filtros['usuario_id']),
                fn ($query) => $query->where(
                    'usuario_id',
                    $filtros['usuario_id']
                )
            )
            ->when(
                !empty($filtros['fecha_desde']),
                fn ($query) => $query->whereDate(
                    'created_at',
                    '>=',
                    $filtros['fecha_desde']
                )
            )
            ->when(
                !empty($filtros['fecha_hasta']),
                fn ($query) => $query->whereDate(
                    'created_at',
                    '<=',
                    $filtros['fecha_hasta']
                )
            )
            ->when(
                !empty($filtros['buscar']),
                function ($query) use ($filtros) {

                    $buscar = trim($filtros['buscar']);

                    $query->where(function ($consulta) use ($buscar) {

                        $consulta
                            ->where('usuario_nombre', 'like', "%{$buscar}%")
                            ->orWhere('entidad_nombre', 'like', "%{$buscar}%")
                            ->orWhere('descripcion', 'like', "%{$buscar}%")
                            ->orWhere('recurso_id', 'like', "%{$buscar}%");
                    });
                }
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Consultar el detalle de una actividad.
     */
    public function obtenerPorId(
        int $id,
        ?int $entidadId,
        bool $alcanceGlobal = false
    ): Auditoria {

        return $this->consultaPorAlcance(
            $entidadId,
            $alcanceGlobal
        )->findOrFail($id);
    }

    /**
     * Restringir las consultas según el alcance autorizado.
     */
    private function consultaPorAlcance(
        ?int $entidadId,
        bool $alcanceGlobal
    ): Builder {

        $query = Auditoria::query();

        if (!$alcanceGlobal) {

            abort_if(
                $entidadId === null,
                403,
                'No tiene una entidad institucional asignada.'
            );

            $query->where('entidad_id', $entidadId);
        }

        return $query;
    }
}
