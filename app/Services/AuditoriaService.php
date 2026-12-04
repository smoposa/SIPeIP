<?php

namespace App\Services;

use App\Models\User;
use App\Models\Auditoria;
use App\Models\Entidad;
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

class AuditoriaService
{
    public function __construct(private readonly AuditoriaRepositoryInterface $auditoriaRepository) {}

    public function registrar(
        string $modulo,
        string $accion,
        string $descripcion,
        ?User $usuario = null,
        ?int $entidadId = null,
        ?string $recursoTipo = null,
        int|string|null $recursoId = null,
        ?array $valoresAnteriores = null,
        ?array $valoresNuevos = null,
        string $resultado = 'Exitoso',
        array $camposPermitidos = []
    ): Auditoria {
        if (!in_array($resultado, ['Exitoso', 'Fallido', 'Denegado'], true)) {
            throw new InvalidArgumentException('El resultado de auditoría no es válido.');
        }
        $usuario = $usuario ?? auth()->user();
        $usuario?->loadMissing('rol');
        $entidad = $entidadId !== null ? Entidad::findOrFail($entidadId) : null;
        $esConsola = app()->runningInConsole() && !app()->runningUnitTests();
        return $this->auditoriaRepository->registrar([
            'usuario_id' => $usuario?->id,
            'usuario_nombre' => $usuario?->name,
            'rol_codigo' => $usuario?->rol?->codigo,
            'rol_nombre' => $usuario?->rol?->nombre,
            'usuario_entidad_id' => $usuario?->entidad_id,
            'entidad_id' => $entidadId,
            'entidad_nombre' => $entidad?->nombre,
            'modulo' => $modulo,
            'accion' => $accion,
            'descripcion' => $descripcion,
            'recurso_tipo' => $recursoTipo,
            'recurso_id' => $recursoId !== null ? (string) $recursoId : null,
            'valores_anteriores' => $this->filtrarValores($valoresAnteriores, $camposPermitidos),
            'valores_nuevos' => $this->filtrarValores($valoresNuevos, $camposPermitidos),
            'resultado' => $resultado,
            'direccion_ip' => $esConsola ? null : request()->ip(),
            'agente_usuario' => $esConsola ? null : mb_substr(request()->userAgent() ?? '', 0, 1000),
            'origen' => $esConsola ? 'Consola' : 'Web',
        ]);
    }

    public function listar(User $usuario, array $filtros = [], int $porPagina = 7): LengthAwarePaginator
    {
        $this->validarAcceso($usuario);
        return $this->auditoriaRepository->obtenerPaginados($usuario->entidad_id, $this->tienePermiso($usuario, 'ver_global'), $filtros, $porPagina);
    }

    public function obtenerDetalle(int $id, User $usuario): Auditoria
    {
        $this->validarAcceso($usuario);
        return $this->auditoriaRepository->obtenerPorId($id, $usuario->entidad_id, $this->tienePermiso($usuario, 'ver_global'));
    }

    public function obtenerDatosConsulta(User $usuario, array $filtros = [], int $porPagina = 7): array
    {
        $this->validarAcceso($usuario);
        $global = $this->tienePermiso($usuario, 'ver_global');
        if (!$global) {
            unset($filtros['entidad_id']);
        }
        return [
            'registros' => $this->listar($usuario, $filtros, $porPagina),
            'resumen' => $this->auditoriaRepository->obtenerResumen($usuario->entidad_id, $global, $filtros),
            'opciones' => $this->auditoriaRepository->obtenerOpciones($usuario->entidad_id, $global),
            'esGlobal' => $global,
            'filtros' => $filtros,
        ];
    }

    public function obtenerDashboard(User $usuario): array
    {
        $this->validarAcceso($usuario);
        $global = $this->tienePermiso($usuario, 'ver_global');
        return [...$this->auditoriaRepository->obtenerDashboard($usuario->entidad_id, $global), 'esGlobal' => $global];
    }

    // El registro de origen debe ser visible para el usuario autenticado.
    public function filtrosRecurso(User $usuario, int $id): array
    {
        $registro = $this->obtenerDetalle($id, $usuario);

        abort_if(
            $registro->modulo === 'seguridad'
                || $registro->recurso_tipo === null || $registro->recurso_tipo === ''
                || $registro->recurso_id === null || $registro->recurso_id === '',
            404
        );

        return [
            'modulo' => $registro->modulo,
            'recurso_tipo' => $registro->recurso_tipo,
            'recurso_id' => $registro->recurso_id,
        ];
    }

    public function obtenerExportacion(User $usuario, array $filtros, int $limite): \Illuminate\Support\Collection
    {
        $this->validarAcceso($usuario);

        $registros = $this->auditoriaRepository->obtenerExportacion(
            $usuario->entidad_id,
            $this->tienePermiso($usuario, 'ver_global'),
            $filtros,
            $limite + 1
        );

        abort_if($registros->count() > $limite, 422, 'Reduzca el rango de fechas o aplique filtros antes de exportar.');

        return $registros;
    }

    private function validarAcceso(User $usuario): void
    {
        abort_unless($usuario->estado === 'Activo' && $this->tienePermiso($usuario, 'ver'), 403, 'No tiene autorización para consultar auditorías.');
        if (!$this->tienePermiso($usuario, 'ver_global')) {
            abort_unless($usuario->entidad_id !== null && $usuario->entidad?->estado === 'Activo', 403, 'No tiene una entidad institucional activa.');
        }
    }

    private function tienePermiso(User $usuario, string $accion): bool
    {
        $usuario->loadMissing('rol.permisos');
        $rol = $usuario->rol;
        if (!$rol || $rol->estado !== 'Activo') {
            return false;
        }
        return $rol->permisos->contains(fn ($permiso) => $permiso->modulo === 'auditoria' && $permiso->accion === $accion);
    }

    private function filtrarValores(?array $valores, array $camposPermitidos): ?array
    {
        if ($valores === null) {
            return null;
        }
        $datos = [];
        foreach ($valores as $campo => $valor) {
            if (!in_array($campo, $camposPermitidos, true)) {
                continue;
            }
            if (preg_match('/password|contrase|token|secret|credential|credencial|otp|mfa|cookie|authorization|session|identificacion/i', (string) $campo)) {
                continue;
            }
            if (!is_scalar($valor) && $valor !== null) {
                continue;
            }
            $datos[$campo] = $valor;
        }
        return $datos;
    }
}
