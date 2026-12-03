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
    public function __construct(
        private readonly AuditoriaRepositoryInterface $auditoriaRepository
    ) {
    }

    /**
     * Registrar una actividad realizada en el sistema.
     */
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

        if (!in_array(
            $resultado,
            ['Exitoso', 'Fallido', 'Denegado'],
            true
        )) {
            throw new InvalidArgumentException(
                'El resultado de auditoría no es válido.'
            );
        }

        $usuario = $usuario ?? auth()->user();

        $usuario?->loadMissing('rol');

        $entidad = $entidadId !== null
            ? Entidad::findOrFail($entidadId)
            : null;

        $esConsola = app()->runningInConsole()
            && !app()->runningUnitTests();

        return $this->auditoriaRepository->registrar([

            // Información histórica del usuario.
            'usuario_id' => $usuario?->id,
            'usuario_nombre' => $usuario?->name,
            'rol_codigo' => $usuario?->rol?->codigo,
            'rol_nombre' => $usuario?->rol?->nombre,
            'usuario_entidad_id' => $usuario?->entidad_id,

            // Entidad afectada.
            'entidad_id' => $entidadId,
            'entidad_nombre' => $entidad?->nombre,

            // Información de la actividad.
            'modulo' => $modulo,
            'accion' => $accion,
            'descripcion' => $descripcion,
            'recurso_tipo' => $recursoTipo,
            'recurso_id' => $recursoId !== null
                ? (string) $recursoId
                : null,

            // Información modificada.
            'valores_anteriores' => $this->filtrarValores(
                $valoresAnteriores,
                $camposPermitidos
            ),

            'valores_nuevos' => $this->filtrarValores(
                $valoresNuevos,
                $camposPermitidos
            ),

            'resultado' => $resultado,

            // Información de origen.
            'direccion_ip' => $esConsola
                ? null
                : request()->ip(),

            'agente_usuario' => $esConsola
                ? null
                : mb_substr(
                    request()->userAgent() ?? '',
                    0,
                    1000
                ),

            'origen' => $esConsola
                ? 'Consola'
                : 'Web',
        ]);
    }

    /**
     * Obtener registros de auditoría según el usuario autorizado.
     */
    public function listar(
        User $usuario,
        array $filtros = [],
        int $porPagina = 7
    ): LengthAwarePaginator {

        $this->validarAcceso($usuario);

        return $this->auditoriaRepository->obtenerPaginados(
            $usuario->entidad_id,
            $this->tienePermiso($usuario, 'ver_global'),
            $filtros,
            $porPagina
        );
    }

    /**
     * Consultar el detalle de un registro autorizado.
     */
    public function obtenerDetalle(
        int $id,
        User $usuario
    ): Auditoria {

        $this->validarAcceso($usuario);

        return $this->auditoriaRepository->obtenerPorId(
            $id,
            $usuario->entidad_id,
            $this->tienePermiso($usuario, 'ver_global')
        );
    }

    /**
     * Validar el acceso al módulo.
     */
    private function validarAcceso(User $usuario): void
    {
        abort_unless(
            $usuario->estado === 'Activo'
                && $this->tienePermiso($usuario, 'ver'),
            403,
            'No tiene autorización para consultar auditorías.'
        );

        if (!$this->tienePermiso($usuario, 'ver_global')) {

            abort_unless(
                $usuario->entidad_id !== null
                    && $usuario->entidad?->estado === 'Activo',
                403,
                'No tiene una entidad institucional activa.'
            );
        }
    }

    /**
     * Comprobar los permisos asignados al rol.
     */
    private function tienePermiso(
        User $usuario,
        string $accion
    ): bool {

        $usuario->loadMissing('rol.permisos');

        $rol = $usuario->rol;

        if (!$rol || $rol->estado !== 'Activo') {
            return false;
        }

        return $rol->permisos->contains(
            fn ($permiso) =>
                $permiso->modulo === 'auditoria'
                && $permiso->accion === $accion
        );
    }

    /**
     * Conservar únicamente los campos autorizados para auditoría.
     */
    private function filtrarValores(
        ?array $valores,
        array $camposPermitidos
    ): ?array {

        if ($valores === null) {
            return null;
        }

        $datos = [];

        foreach ($valores as $campo => $valor) {

            if (!in_array($campo, $camposPermitidos, true)) {
                continue;
            }

            // Excluir credenciales y datos personales sensibles.
            if (preg_match(
                '/password|contrase|token|secret|credential|credencial|otp|mfa|cookie|authorization|session|identificacion/i',
                (string) $campo
            )) {
                continue;
            }

            // Evitar guardar objetos o estructuras completas.
            if (!is_scalar($valor) && $valor !== null) {
                continue;
            }

            $datos[$campo] = $valor;
        }

        return $datos;
    }
}
