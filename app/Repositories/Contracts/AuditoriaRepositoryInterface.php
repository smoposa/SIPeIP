<?php

namespace App\Repositories\Contracts;

use App\Models\Auditoria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditoriaRepositoryInterface
{
    public function obtenerExportacion(?int $entidadId, bool $alcanceGlobal, array $filtros, int $limite): \Illuminate\Support\Collection;

    public function registrar(array $datos): Auditoria;
    public function obtenerPaginados(?int $entidadId, bool $alcanceGlobal = false, array $filtros = [], int $porPagina = 7): LengthAwarePaginator;
    public function obtenerPorId(int $id, ?int $entidadId, bool $alcanceGlobal = false): Auditoria;
    public function obtenerResumen(?int $entidadId, bool $alcanceGlobal, array $filtros = []): array;
    public function obtenerDashboard(?int $entidadId, bool $alcanceGlobal): array;
    public function obtenerOpciones(?int $entidadId, bool $alcanceGlobal): array;
}
