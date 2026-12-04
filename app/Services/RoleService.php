<?php

namespace App\Services;

use App\Enums\EstadoRol;
use App\Models\Rol;
use App\Models\User;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RoleService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
        private readonly AuditoriaAdministracionService $auditoria
    ) {}

    public function obtenerResumen(bool $incluirRoles = true): array
    {
        return [
            'totalRoles' => $this->roleRepository->contarTodos(),
            'rolesActivos' => $this->roleRepository->contarPorEstado(EstadoRol::ACTIVO->value),
            'rolesInactivos' => $this->roleRepository->contarPorEstado(EstadoRol::INACTIVO->value),
            'roles' => $incluirRoles ? $this->roleRepository->obtenerTodosOrdenados() : null,
        ];
    }

    public function obtenerRolesPaginados(string $buscar = '', string $estado = ''): LengthAwarePaginator
    {
        $porPagina = request()->integer('per_page', 7);
        if (!in_array($porPagina, [7, 10, 15], true)) { $porPagina = 7; }
        return $this->roleRepository->obtenerPaginados($buscar, $estado, $porPagina);
    }

    public function obtenerRolesAsignables(User $usuarioAutenticado): Collection
    {
        if ($usuarioAutenticado->rol?->codigo === 'ADMIN_GLOBAL') {
            return $this->roleRepository->obtenerTodosOrdenados()->where('estado', EstadoRol::ACTIVO->value)->values();
        }
        return $this->roleRepository->obtenerAsignablesInstitucion();
    }

    public function obtenerPorId(int $id): Rol
    {
        return $this->roleRepository->obtenerPorId($id);
    }

    public function crear(array $datos): Rol
    {
        $permisosSeleccionados = $datos['permisos'] ?? [];
        unset($datos['permisos']);
        $datos['estado'] = EstadoRol::ACTIVO->value;
        $datos['asignable_institucion'] = (bool) ($datos['asignable_institucion'] ?? false);
        return DB::transaction(function () use ($datos, $permisosSeleccionados) {
            $actor = $this->auditoria->actor();
            $rol = $this->roleRepository->crear($datos)->refresh();
            $rol->permisos()->sync($permisosSeleccionados);
            $this->auditoria->registrar($rol, 'crear', 'Se registró un rol.', $actor, null, $this->auditoria->datos($rol));
            $this->auditoria->cambiosPermisos($rol, [], $this->auditoria->permisos($rol), $actor);
            return $rol;
        });
    }

    public function actualizar(Rol $rol, array $datos): Rol
    {
        $datos['asignable_institucion'] = (bool) ($datos['asignable_institucion'] ?? false);
        return $this->actualizarConAuditoria($rol, $datos, 'editar', 'Se actualizó la información del rol.');
    }

    public function actualizarPermisos(Rol $rol, array $permisosSeleccionados): void
    {
        DB::transaction(function () use ($rol, $permisosSeleccionados) {
            $actor = $this->auditoria->actor();
            // Serializar modificaciones concurrentes de los permisos del mismo rol.
            $rol = Rol::query()->lockForUpdate()->findOrFail($rol->id);
            $antes = $this->auditoria->permisos($rol);
            $rol->permisos()->sync($permisosSeleccionados);
            $rol->touch();
            $this->auditoria->cambiosPermisos($rol, $antes, $this->auditoria->permisos($rol), $actor);
        });
    }

    public function actualizarAsignacionInstitucional(array $rolesSeleccionados): void
    {
        DB::transaction(function () use ($rolesSeleccionados) {
            $actor = $this->auditoria->actor();
            $roles = Rol::query()->orderBy('id')->lockForUpdate()->get();
            $antes = $roles->mapWithKeys(fn (Rol $rol) => [$rol->id => $this->auditoria->datos($rol)])->all();
            $this->roleRepository->actualizarAsignacionInstitucional($rolesSeleccionados);
            foreach (Rol::query()->orderBy('id')->get() as $rol) {
                if (!array_key_exists($rol->id, $antes)) { continue; }
                $this->auditoria->registrar($rol, 'cambiar_asignacion_institucional', 'Se modificó la disponibilidad institucional del rol.', $actor, $antes[$rol->id], $this->auditoria->datos($rol));
            }
        });
    }

    public function actualizarEstado(Rol $rol, bool $activo): Rol
    {
        return $this->actualizarConAuditoria($rol, [
            'estado' => $activo ? EstadoRol::ACTIVO->value : EstadoRol::INACTIVO->value,
        ], 'cambiar_estado', 'Se modificó el estado del rol.');
    }

    private function actualizarConAuditoria(Rol $rol, array $datos, string $accion, string $descripcion): Rol
    {
        return DB::transaction(function () use ($rol, $datos, $accion, $descripcion) {
            $actor = $this->auditoria->actor();
            $rol = Rol::query()->lockForUpdate()->findOrFail($rol->id);
            $antes = $this->auditoria->datos($rol);
            $rol = $this->roleRepository->actualizar($rol, $datos);
            $this->auditoria->registrar($rol, $accion, $descripcion, $actor, $antes, $this->auditoria->datos($rol));
            return $rol;
        });
    }
}
