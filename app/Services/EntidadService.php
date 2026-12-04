<?php

namespace App\Services;

use App\Enums\EstadoEntidad;
use App\Models\Entidad;
use App\Models\User;
use App\Repositories\Contracts\EntidadRepositoryInterface;
use Illuminate\Support\Facades\DB;

class EntidadService
{
    public function __construct(
        private readonly EntidadRepositoryInterface $entidadRepository,
        private readonly AuditoriaAdministracionService $auditoria
    ) {}

    public function obtenerResumen(User $usuarioAutenticado): array
    {
        $global = $this->esAdministradorGlobal($usuarioAutenticado);
        // Un usuario sin entidad nunca recibe acceso global.
        $entidadId = $global ? null : (int) $usuarioAutenticado->entidad_id;
        $buscar = trim(request()->string('buscar')->toString());
        $estado = request()->string('estado')->toString();
        $porPagina = request()->integer('per_page', 7);
        if (!in_array($estado, ['Activo', 'Inactivo'], true)) { $estado = ''; }
        if (!in_array($porPagina, [7, 10, 15], true)) { $porPagina = 7; }
        $activas = $global
            ? $this->entidadRepository->contarPorEstado(EstadoEntidad::ACTIVO->value)
            : $this->entidadRepository->contarPorEstadoYEntidad(EstadoEntidad::ACTIVO->value, $entidadId);
        $inactivas = $global
            ? $this->entidadRepository->contarPorEstado(EstadoEntidad::INACTIVO->value)
            : $this->entidadRepository->contarPorEstadoYEntidad(EstadoEntidad::INACTIVO->value, $entidadId);
        return [
            'totalEntidades' => $global ? $this->entidadRepository->contarTodas() : $activas + $inactivas,
            'entidadesActivas' => $activas,
            'entidadesInactivas' => $inactivas,
            'entidades' => $this->entidadRepository->obtenerPaginadas($entidadId, $buscar, $estado, $porPagina),
        ];
    }

    public function obtenerPorId(int $id, User $usuarioAutenticado): Entidad
    {
        $entidad = $this->entidadRepository->obtenerPorId($id);
        if ($this->esAdministradorGlobal($usuarioAutenticado)) { return $entidad; }
        if ($entidad->id !== $usuarioAutenticado->entidad_id) {
            abort(403, 'No tiene autorización para acceder a esta entidad.');
        }
        return $entidad;
    }

    public function crear(array $datos): Entidad
    {
        return DB::transaction(function () use ($datos) {
            $actor = $this->auditoria->actor();
            $entidad = $this->entidadRepository->crear([...$datos, 'estado' => EstadoEntidad::ACTIVO->value])->refresh();
            $this->auditoria->registrar($entidad, 'crear', 'Se registró una entidad.', $actor, null, $this->auditoria->datos($entidad), $entidad->id);
            return $entidad;
        });
    }

    public function actualizar(Entidad $entidad, array $datos): Entidad
    {
        return $this->actualizarConAuditoria($entidad, $datos, 'editar', 'Se actualizó la información de la entidad.');
    }

    public function actualizarEstado(Entidad $entidad, bool $activo): Entidad
    {
        return $this->actualizarConAuditoria($entidad, [
            'estado' => $activo ? EstadoEntidad::ACTIVO->value : EstadoEntidad::INACTIVO->value,
        ], 'cambiar_estado', 'Se modificó el estado de la entidad.');
    }

    private function actualizarConAuditoria(Entidad $entidad, array $datos, string $accion, string $descripcion): Entidad
    {
        return DB::transaction(function () use ($entidad, $datos, $accion, $descripcion) {
            $actor = $this->auditoria->actor();
            $entidad = Entidad::query()->lockForUpdate()->findOrFail($entidad->id);
            $antes = $this->auditoria->datos($entidad);
            $entidad = $this->entidadRepository->actualizar($entidad, $datos);
            $this->auditoria->registrar($entidad, $accion, $descripcion, $actor, $antes, $this->auditoria->datos($entidad), $entidad->id);
            return $entidad;
        });
    }

    private function esAdministradorGlobal(User $usuario): bool
    {
        return $usuario->rol?->codigo === 'ADMIN_GLOBAL';
    }
}
