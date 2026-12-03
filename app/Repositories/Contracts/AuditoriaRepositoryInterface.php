<?php

namespace App\Repositories\Contracts;

use App\Models\Auditoria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditoriaRepositoryInterface
{
    /**
     * Registrar una actividad de auditoría.
     */
    public function registrar(array $datos): Auditoria;

    /**
     * Consultar registros de auditoría paginados.
     */
    public function obtenerPaginados(
        ?int $entidadId,
        bool $alcanceGlobal = false,
        array $filtros = [],
        int $porPagina = 7
    ): LengthAwarePaginator;

    /**
     * Consultar el detalle de un registro de auditoría.
     */
    public function obtenerPorId(
        int $id,
        ?int $entidadId,
        bool $alcanceGlobal = false
    ): Auditoria;
}
