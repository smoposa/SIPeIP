<?php

namespace App\Services;

use App\Enums\EstadoUsuario;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository,
        protected RoleRepositoryInterface $roleRepository,
        private readonly AuditoriaAdministracionService $auditoria
    ) {}

    public function obtenerUsuarios(User $usuarioAutenticado): Collection
    {
        if ($this->esAdministradorGlobal($usuarioAutenticado)) {
            return $this->userRepository->obtenerTodos();
        }
        return $this->userRepository->obtenerPorEntidad($usuarioAutenticado->entidad_id);
    }

    /** Aplicar el ámbito institucional antes de consultar usuarios paginados. */
    public function obtenerUsuariosPaginados(User $usuarioAutenticado, string $buscar = '', string $estado = '', int $porPagina = 7, ?int $entidadId = null, bool $sinEntidad = false): LengthAwarePaginator
    {
        if (!$this->esAdministradorGlobal($usuarioAutenticado)) {
            abort_if($usuarioAutenticado->entidad_id === null, 403, 'No tiene una entidad asignada.');
            $entidadId = $usuarioAutenticado->entidad_id;
            $sinEntidad = false;
        }
        $porPagina = in_array($porPagina, [7, 10, 15], true) ? $porPagina : 7;
        $estado = in_array($estado, ['Activo', 'Inactivo'], true) ? $estado : '';
        return $this->userRepository->obtenerPaginados($entidadId, trim($buscar), $estado, $porPagina, $sinEntidad);
    }

    public function obtenerResumen(User $usuarioAutenticado): array
    {
        $global = $this->esAdministradorGlobal($usuarioAutenticado);
        abort_if(!$global && $usuarioAutenticado->entidad_id === null, 403, 'No tiene una entidad asignada.');
        $entidadId = $global ? null : $usuarioAutenticado->entidad_id;
        $total = $entidadId === null ? $this->userRepository->contarTodos() : $this->userRepository->contarPorEntidad($entidadId);
        return [
            'totalUsuarios' => $total,
            'usuariosActivos' => $this->userRepository->contarPorEstado(EstadoUsuario::ACTIVO->value, $entidadId),
            'usuariosInactivos' => $this->userRepository->contarPorEstado(EstadoUsuario::INACTIVO->value, $entidadId),
        ];
    }

    public function buscarPorId(int $id, User $usuarioAutenticado): User
    {
        $usuario = $this->userRepository->buscarPorId($id);
        if ($this->esAdministradorGlobal($usuarioAutenticado)) { return $usuario; }
        if ($usuario->entidad_id !== $usuarioAutenticado->entidad_id) {
            abort(403, 'No tiene autorización para acceder a este usuario.');
        }
        return $usuario;
    }

    public function crear(array $datos, User $usuarioAutenticado): User
    {
        $this->validarRolAsignable((int) $datos['rol_id'], $usuarioAutenticado);
        if (!$this->esAdministradorGlobal($usuarioAutenticado)) {
            $datos['entidad_id'] = $usuarioAutenticado->entidad_id;
        }
        $datos['name'] = trim(($datos['nombres'] ?? '') . ' ' . ($datos['apellidos'] ?? ''));
        $datos['estado'] = EstadoUsuario::ACTIVO->value;
        if (isset($datos['password'])) { $datos['password'] = Hash::make($datos['password']); }
        return DB::transaction(function () use ($datos, $usuarioAutenticado) {
            $actor = $this->auditoria->actor($usuarioAutenticado);
            $usuario = $this->userRepository->crear($datos)->refresh();
            $this->auditoria->registrar($usuario, 'crear', 'Se registró un usuario.', $actor, null, $this->auditoria->datos($usuario), $usuario->entidad_id);
            return $usuario;
        });
    }

    public function actualizar(User $usuario, array $datos): bool
    {
        if (isset($datos['nombres']) || isset($datos['apellidos'])) {
            $nombres = $datos['nombres'] ?? $usuario->nombres;
            $apellidos = $datos['apellidos'] ?? $usuario->apellidos;
            $datos['name'] = trim($nombres . ' ' . $apellidos);
        }
        return $this->actualizarConAuditoria($usuario, $datos, 'editar', 'Se actualizó la información del usuario.');
    }

    public function cambiarEstado(User $usuario, string $estado, User $usuarioAutenticado): bool
    {
        if ($usuario->id === $usuarioAutenticado->id && $estado === EstadoUsuario::INACTIVO->value) {
            throw new \DomainException('No puede desactivar su propio usuario.');
        }
        if ($usuario->rol?->codigo === 'ADMIN_GLOBAL' && $usuario->estado === EstadoUsuario::ACTIVO->value && $estado === EstadoUsuario::INACTIVO->value) {
            if ($this->userRepository->contarAdministradoresGlobalesActivos() <= 1) {
                throw new \DomainException('No puede desactivar al último Administrador Global activo del sistema.');
            }
        }
        return $this->actualizarConAuditoria($usuario, ['estado' => $estado], 'cambiar_estado', 'Se modificó el estado del usuario.', $usuarioAutenticado);
    }

    public function cambiarRol(User $usuario, int $rolId, User $usuarioAutenticado): bool
    {
        $this->validarRolAsignable($rolId, $usuarioAutenticado);
        return $this->actualizarConAuditoria($usuario, ['rol_id' => $rolId], 'cambiar_rol', 'Se modificó el rol del usuario.', $usuarioAutenticado);
    }

    public function cambiarEntidad(User $usuario, ?int $entidadId): bool
    {
        return $this->actualizarConAuditoria($usuario, ['entidad_id' => $entidadId], 'cambiar_entidad', 'Se modificó la entidad asignada al usuario.');
    }

    public function cambiarPassword(User $usuario, string $password): bool
    {
        return DB::transaction(function () use ($usuario, $password) {
            $actor = $this->auditoria->actor();
            User::query()->whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            $usuario->refresh();
            $resultado = $this->userRepository->actualizar($usuario, ['password' => Hash::make($password)]);
            if ($resultado) {
                $this->auditoria->cambioPassword($usuario, $actor);
            }
            return $resultado;
        });
    }

    private function actualizarConAuditoria(User $usuario, array $datos, string $accion, string $descripcion, ?User $usuarioAutenticado = null): bool
    {
        return DB::transaction(function () use ($usuario, $datos, $accion, $descripcion, $usuarioAutenticado) {
            $actor = $this->auditoria->actor($usuarioAutenticado);
            User::query()->whereKey($usuario->id)->lockForUpdate()->firstOrFail();
            $usuario->refresh();
            $antes = $this->auditoria->datos($usuario);
            $entidadAnterior = $usuario->entidad_id;
            $resultado = $this->userRepository->actualizar($usuario, $datos);
            if (!$resultado) { return false; }
            $usuario->refresh();
            $despues = $this->auditoria->datos($usuario);
            $this->auditoria->registrar($usuario, $accion, $descripcion, $actor, $antes, $despues, $usuario->entidad_id);
            // La institución de origen también conserva evidencia del traslado.
            if ($entidadAnterior !== null && $entidadAnterior !== $usuario->entidad_id) {
                $this->auditoria->registrar($usuario, $accion, $descripcion, $actor, $antes, $despues, $entidadAnterior);
            }
            return true;
        });
    }

    private function validarRolAsignable(int $rolId, User $usuarioAutenticado): void
    {
        $rol = $this->roleRepository->obtenerPorId($rolId);
        if ($rol->estado !== 'Activo') { abort(403, 'No puede asignar un rol que se encuentra inactivo.'); }
        if ($this->esAdministradorGlobal($usuarioAutenticado)) { return; }
        if (!$rol->asignable_institucion) { abort(403, 'No tiene autorización para asignar este rol.'); }
    }

    private function esAdministradorGlobal(User $usuario): bool
    {
        return $usuario->rol?->codigo === 'ADMIN_GLOBAL';
    }
}
