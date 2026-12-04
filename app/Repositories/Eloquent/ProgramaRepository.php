<?php

namespace App\Repositories\Eloquent;

use App\Models\Objetivo;
use App\Models\Programa;
use App\Models\User;
use App\Repositories\Contracts\ProgramaRepositoryInterface;
use App\Services\AuditoriaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use LogicException;

class ProgramaRepository implements ProgramaRepositoryInterface
{
    public function __construct(private readonly Programa $model) {}

    public function contarPorEntidad(int $entidadId): int
    {
        return $this->model->newQuery()->where('entidad_id', $entidadId)->count();
    }

    public function contarActivosPorEntidad(int $entidadId): int
    {
        return $this->model->newQuery()->where('entidad_id', $entidadId)->where('estado', 'Activo')->count();
    }

    public function contarInactivosPorEntidad(int $entidadId): int
    {
        return $this->model->newQuery()->where('entidad_id', $entidadId)->where('estado', 'Inactivo')->count();
    }

    public function obtenerUltimoPorEntidad(int $entidadId): ?Programa
    {
        return $this->model->newQuery()->where('entidad_id', $entidadId)->orderByDesc('id')->first();
    }

    public function listarPorEntidad(int $entidadId, int $porPagina = 10): LengthAwarePaginator
    {
        return $this->model->newQuery()->where('entidad_id', $entidadId)
            ->with(['entidad', 'responsable.rol', 'usuario', 'objetivos'])
            ->withCount('proyectos')->orderByDesc('id')->paginate($porPagina);
    }

    public function buscarPorIdYEntidad(int $id, int $entidadId): Programa
    {
        return $this->model->newQuery()->where('entidad_id', $entidadId)
            ->with(['entidad', 'responsable.rol', 'usuario', 'objetivos.metas.indicadores', 'proyectos'])
            ->findOrFail($id);
    }

    public function obtenerResponsablesActivosPorEntidad(int $entidadId): Collection
    {
        return User::query()->where('entidad_id', $entidadId)->where('estado', 'Activo')
            ->with('rol')->orderBy('nombres')->orderBy('apellidos')->get();
    }

    public function obtenerObjetivosActivosPorEntidad(int $entidadId): Collection
    {
        return Objetivo::query()->whereHas('plan', fn ($query) => $query->where('entidad_id', $entidadId))
            ->where('estado', 'Activo')->with('plan')->orderBy('codigo')->get();
    }

    public function crear(array $datos): Programa
    {
        return $this->model->newQuery()->create($datos);
    }

    public function actualizar(Programa $programa, array $datos): Programa
    {
        $programa->fill($datos);
        $programa->save();
        return $programa->refresh();
    }

    /** Registrar cada asociación real dentro de la transacción del programa. */
    public function sincronizarObjetivos(Programa $programa, array $objetivos): void
    {
        $programa->getConnection()->transaction(function () use ($programa, $objetivos) {
            $bloqueado = $programa->newQuery()->whereKey($programa->getKey())->lockForUpdate()->firstOrFail();
            $actor = auth()->user();
            $cambios = $bloqueado->objetivos()->sync($objetivos);
            if (!$actor instanceof User) {
                return;
            }
            $entidadId = (int) $bloqueado->entidad_id;
            if (!$entidadId) {
                throw new LogicException('El programa no tiene entidad propietaria.');
            }
            $auditoria = app(AuditoriaService::class);
            foreach (['attached' => 'vincular_objetivo', 'detached' => 'desvincular_objetivo'] as $tipo => $accion) {
                foreach ($cambios[$tipo] as $objetivoId) {
                    $datos = ['objetivo_id' => (int) $objetivoId];
                    $auditoria->registrar(
                        modulo: 'programas',
                        accion: $accion,
                        descripcion: $tipo === 'attached' ? 'Vinculación de objetivo estratégico al programa.' : 'Desvinculación de objetivo estratégico del programa.',
                        usuario: $actor,
                        entidadId: $entidadId,
                        recursoTipo: 'Programa',
                        recursoId: $bloqueado->getKey(),
                        valoresAnteriores: $tipo === 'detached' ? $datos : null,
                        valoresNuevos: $tipo === 'attached' ? $datos : null,
                        camposPermitidos: ['objetivo_id']
                    );
                }
            }
        });
        $programa->unsetRelation('objetivos');
    }
}
