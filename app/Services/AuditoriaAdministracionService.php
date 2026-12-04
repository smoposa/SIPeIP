<?php

namespace App\Services;

use App\Models\Entidad;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditoriaAdministracionService
{
    private const CAMPOS_USUARIO = ['name', 'nombres', 'apellidos', 'email', 'cargo', 'estado', 'rol_id', 'entidad_id'];
    private const CAMPOS_ROL = ['nombre', 'codigo', 'descripcion', 'estado', 'asignable_institucion'];
    private const CAMPOS_ENTIDAD = ['codigoInstitucional', 'ruc', 'nombre', 'siglas', 'tipoEntidad', 'nivelGobierno', 'provincia', 'canton', 'parroquia', 'direccion', 'telefono', 'correoInstitucional', 'estado'];

    public function __construct(private readonly AuditoriaService $auditoriaService) {}

    /** Conservar la identidad del actor antes de modificar cualquier registro. */
    public function actor(?User $usuario = null): ?User
    {
        $usuario = $usuario ?? auth()->user();
        return $usuario ? $usuario->fresh(['rol']) : null;
    }

    /** Obtener exclusivamente los atributos autorizados del registro. */
    public function datos(Model $modelo): array
    {
        $campos = match (true) {
            $modelo instanceof User => self::CAMPOS_USUARIO,
            $modelo instanceof Rol => self::CAMPOS_ROL,
            $modelo instanceof Entidad => self::CAMPOS_ENTIDAD,
            default => throw new \InvalidArgumentException('Modelo no admitido para auditoría administrativa.'),
        };
        return $modelo->only($campos);
    }

    /** Registrar únicamente los campos modificados; las altas y bajas conservan su fotografía completa. */
    public function registrar(Model $modelo, string $accion, string $descripcion, ?User $actor, ?array $antes, ?array $despues, ?int $entidadId = null): void
    {
        [$modulo, $tipo] = match (true) {
            $modelo instanceof User => ['usuarios', 'Usuario'],
            $modelo instanceof Rol => ['roles', 'Rol'],
            $modelo instanceof Entidad => ['entidades', 'Entidad'],
            default => throw new \InvalidArgumentException('Modelo no admitido para auditoría administrativa.'),
        };

        if ($antes !== null && $despues !== null) {
            $cambios = array_filter($despues, fn ($valor, $campo) => !array_key_exists($campo, $antes) || $antes[$campo] !== $valor, ARRAY_FILTER_USE_BOTH);
            if ($cambios === []) {
                return;
            }
            $antes = array_intersect_key($antes, $cambios);
            $despues = $cambios;
        }

        $this->auditoriaService->registrar(
            modulo: $modulo,
            accion: $accion,
            descripcion: $descripcion,
            usuario: $actor,
            entidadId: $entidadId,
            recursoTipo: $tipo,
            recursoId: $modelo->getKey(),
            valoresAnteriores: $antes,
            valoresNuevos: $despues,
            camposPermitidos: array_keys($this->datos($modelo))
        );
    }

    /** Guardar un cambio administrativo de clave sin incluir la clave ni su hash. */
    public function cambioPassword(User $usuario, ?User $actor): void
    {
        $this->auditoriaService->registrar(
            modulo: 'usuarios', accion: 'cambiar_password',
            descripcion: 'Se restableció administrativamente la contraseña de un usuario.',
            usuario: $actor, entidadId: $usuario->entidad_id,
            recursoTipo: 'Usuario', recursoId: $usuario->id
        );
    }

    /** Obtener permisos por identificador y nombre estable, antes o después de sync(). */
    public function permisos(Rol $rol): array
    {
        return $rol->permisos()->get()->mapWithKeys(fn ($permiso) => [
            $permiso->id => $permiso->modulo . '.' . $permiso->accion,
        ])->all();
    }

    /** Un registro por permiso agregado o retirado, sin guardar arreglos completos. */
    public function cambiosPermisos(Rol $rol, array $antes, array $despues, ?User $actor): void
    {
        foreach ([true, false] as $asignado) {
            $cambios = $asignado ? array_diff_key($despues, $antes) : array_diff_key($antes, $despues);
            foreach ($cambios as $id => $codigo) {
                $this->auditoriaService->registrar(
                    modulo: 'roles',
                    accion: $asignado ? 'asignar_permiso' : 'revocar_permiso',
                    descripcion: $asignado ? 'Se asignó un permiso al rol.' : 'Se revocó un permiso del rol.',
                    usuario: $actor,
                    recursoTipo: 'Rol', recursoId: $rol->id,
                    valoresAnteriores: ['permiso_id' => $id, 'permiso' => $codigo, 'asignado' => !$asignado],
                    valoresNuevos: ['permiso_id' => $id, 'permiso' => $codigo, 'asignado' => $asignado],
                    camposPermitidos: ['permiso_id', 'permiso', 'asignado']
                );
            }
        }
    }
}
