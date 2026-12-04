<?php

namespace App\Repositories\Eloquent;

use App\Models\Auditoria;
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AuditoriaRepository implements AuditoriaRepositoryInterface
{
    // Limitar la consulta antes de materializar los registros.
    public function obtenerExportacion(?int $entidadId, bool $alcanceGlobal, array $filtros, int $limite): \Illuminate\Support\Collection
    {
        return $this->consultaFiltrada($entidadId, $alcanceGlobal, $filtros)
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limite)->get();
    }

    public function registrar(array $datos): Auditoria
    {
        return Auditoria::create($datos);
    }

    public function obtenerPaginados(?int $entidadId, bool $alcanceGlobal = false, array $filtros = [], int $porPagina = 7): LengthAwarePaginator
    {
        $porPagina = in_array($porPagina, [7, 10, 15], true) ? $porPagina : 7;
        return $this->consultaFiltrada($entidadId, $alcanceGlobal, $filtros)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($porPagina)->appends([...array_diff_key($filtros, ['solo_cambios' => true, 'recurso_tipo' => true, 'recurso_id' => true]), 'per_page' => $porPagina]);
    }

    public function obtenerPorId(int $id, ?int $entidadId, bool $alcanceGlobal = false): Auditoria
    {
        return $this->consultaPorAlcance($entidadId, $alcanceGlobal)->findOrFail($id);
    }

    public function obtenerResumen(?int $entidadId, bool $alcanceGlobal, array $filtros = []): array
    {
        $conteos = $this->consultaFiltrada($entidadId, $alcanceGlobal, $filtros)
            ->selectRaw('resultado, COUNT(*) as cantidad')->groupBy('resultado')
            ->pluck('cantidad', 'resultado');
        return [
            'total' => (int) $conteos->sum(),
            'exitosos' => (int) $conteos->get('Exitoso', 0),
            'fallidos' => (int) $conteos->get('Fallido', 0),
            'denegados' => (int) $conteos->get('Denegado', 0),
        ];
    }

    public function obtenerDashboard(?int $entidadId, bool $alcanceGlobal): array
    {
        $base = $this->consultaPorAlcance($entidadId, $alcanceGlobal);
        $modulos = (clone $base)->selectRaw('modulo, COUNT(*) as cantidad')->groupBy('modulo')->orderByDesc('cantidad')->orderBy('modulo')->get();
        $hoy = CarbonImmutable::now('America/Guayaquil')->startOfDay();
        $dias = [];
        for ($i = 6; $i >= 0; $i--) {
            $dia = $hoy->subDays($i);
            $dias[] = ['fecha' => $dia->format('d/m'), 'total' => (clone $base)
                ->where('created_at', '>=', $dia->utc()->format('Y-m-d H:i:s'))
                ->where('created_at', '<', $dia->addDay()->utc()->format('Y-m-d H:i:s'))->count()];
        }
        return ['resumen' => $this->obtenerResumen($entidadId, $alcanceGlobal), 'modulos' => $modulos, 'dias' => $dias,
            'recientes' => (clone $base)->orderByDesc('created_at')->orderByDesc('id')->limit(7)->get()];
    }

    public function obtenerOpciones(?int $entidadId, bool $alcanceGlobal): array
    {
        $consulta = $this->consultaPorAlcance($entidadId, $alcanceGlobal);
        // Usar instantáneas históricas, incluso si el usuario o entidad ya no existe.
        $usuarios = (clone $consulta)->whereNotNull('usuario_id')
            ->selectRaw('usuario_id, MAX(usuario_nombre) as nombre')
            ->groupBy('usuario_id')->orderBy('nombre')->get();
        $entidades = $alcanceGlobal
            ? (clone $consulta)->whereNotNull('entidad_id')
                ->selectRaw('entidad_id, MAX(entidad_nombre) as nombre')
                ->groupBy('entidad_id')->orderBy('nombre')->get()
            : collect();
        return [
            'usuarios' => $usuarios,
            'entidades' => $entidades,
            'modulos' => (clone $consulta)->select('modulo')->distinct()->orderBy('modulo')->pluck('modulo'),
            'acciones' => (clone $consulta)->select('accion')->distinct()->orderBy('accion')->pluck('accion'),
        ];
    }

    private function consultaFiltrada(?int $entidadId, bool $alcanceGlobal, array $filtros): Builder
    {
        $query = $this->consultaPorAlcance($entidadId, $alcanceGlobal);
        if (!empty($filtros['solo_cambios'])) {
            $query->where('modulo', '!=', 'seguridad')->where(function (Builder $q) {
                $q->whereNotNull('valores_anteriores')->orWhereNotNull('valores_nuevos');
            });
        }
        foreach (['modulo', 'accion', 'resultado', 'recurso_tipo', 'recurso_id'] as $campo) {
            if (isset($filtros[$campo]) && $filtros[$campo] !== '') {
                $query->where($campo, $filtros[$campo]);
            }
        }
        if (!empty($filtros['usuario_id'])) {
            $filtros['usuario_id'] === 'sin_usuario'
                ? $query->whereNull('usuario_id') : $query->where('usuario_id', $filtros['usuario_id']);
        }
        // Nunca permitir que el filtro amplíe el alcance institucional.
        if ($alcanceGlobal && !empty($filtros['entidad_id'])) {
            $filtros['entidad_id'] === 'global'
                ? $query->whereNull('entidad_id') : $query->where('entidad_id', $filtros['entidad_id']);
        }
        // Día calendario de Ecuador continental; límites convertidos a UTC.
        if (!empty($filtros['fecha_desde'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse($filtros['fecha_desde'], 'America/Guayaquil')->startOfDay()->utc()->format('Y-m-d H:i:s'));
        }
        if (!empty($filtros['fecha_hasta'])) {
            $query->where('created_at', '<', CarbonImmutable::parse($filtros['fecha_hasta'], 'America/Guayaquil')->startOfDay()->addDay()->utc()->format('Y-m-d H:i:s'));
        }
        $buscar = trim($filtros['buscar'] ?? '');
        if ($buscar !== '') {
            $query->where(function (Builder $consulta) use ($buscar) {
                $consulta->where('usuario_nombre', 'like', "%{$buscar}%")
                    ->orWhere('entidad_nombre', 'like', "%{$buscar}%")
                    ->orWhere('descripcion', 'like', "%{$buscar}%")
                    ->orWhere('recurso_id', 'like', "%{$buscar}%")
                    ->orWhere('rol_nombre', 'like', "%{$buscar}%");
            });
        }
        return $query;
    }

    private function consultaPorAlcance(?int $entidadId, bool $alcanceGlobal): Builder
    {
        $query = Auditoria::query();
        if (!$alcanceGlobal) {
            abort_if($entidadId === null, 403, 'No tiene una entidad institucional asignada.');
            $query->where('entidad_id', $entidadId);
        }
        return $query;
    }
}
