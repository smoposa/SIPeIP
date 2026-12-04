<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class AuditoriaController extends Controller
{
    public function __construct(private readonly AuditoriaService $servicio) {}

    public function index(Request $request): Response
    {
        return $this->consulta($request, 'bitacora');
    }

    public function resumen(Request $request): Response
    {
        $this->autorizar('auditoria');
        return response()->view('auditoria.resumen', $this->servicio->obtenerDashboard($request->user()))->header('Cache-Control', 'no-store, private');
    }

    public function seguridad(Request $request): Response
    {
        return $this->consulta($request, 'seguridad');
    }

    public function historial(Request $request): Response
    {
        return $this->consulta($request, 'historial');
    }

    private function consulta(Request $request, string $seccion): Response
    {
        $this->autorizar('auditoria');
        $datos = $this->validarFiltros($request);
        $usuario = $request->user();
        $filtros = array_filter(Arr::except($datos, ['per_page', 'page', 'detalle']), fn ($valor) => $valor !== null && $valor !== '');
        if ($seccion === 'seguridad') { $filtros['modulo'] = 'seguridad'; }
        if ($seccion === 'historial') { $filtros['solo_cambios'] = true; }
        $consulta = $this->servicio->obtenerDatosConsulta($usuario, $filtros, (int) ($datos['per_page'] ?? 7));
        $consulta['detalle'] = isset($datos['detalle']) ? $this->servicio->obtenerDetalle((int) $datos['detalle'], $usuario) : null;
        if ($consulta['detalle'] && (($seccion === 'seguridad' && $consulta['detalle']->modulo !== 'seguridad') || ($seccion === 'historial' && ($consulta['detalle']->modulo === 'seguridad' || ($consulta['detalle']->valores_anteriores === null && $consulta['detalle']->valores_nuevos === null))))) { abort(404); }
        $consulta['seccion'] = $seccion;
        $consulta['rutaConsulta'] = match ($seccion) { 'seguridad' => 'auditoria.seguridad', 'historial' => 'auditoria.historial', default => 'auditoria.index' };
        $consulta['registros']->withPath(route($consulta['rutaConsulta']));
        unset($consulta['filtros']['solo_cambios']);
        $consulta['parametros'] = [...$consulta['filtros'], 'per_page' => $consulta['registros']->perPage(), 'page' => $consulta['registros']->currentPage()];
        return response()->view('auditoria.index', $consulta)->header('Cache-Control', 'no-store, private');
    }

    // Historial basado en una actividad previamente autorizada.
    public function recurso(Request $request, int $id): Response
    {
        $this->autorizar('auditoria');
        $datos = $this->validarFiltros($request);
        $usuario = $request->user();
        $filtros = $this->servicio->filtrosRecurso($usuario, $id);
        $registros = $this->servicio->listar($usuario, $filtros, (int) ($datos['per_page'] ?? 7));
        $registros->withPath(route('auditoria.recurso', $id));

        return response()->view('auditoria.historial-recurso', [
            'registros' => $registros,
            'filtros' => $filtros,
            'origen' => $id,
        ])->header('Cache-Control', 'no-store, private');
    }

    // Exportar la consulta completa, no solamente la página visible.
    public function exportar(Request $request, string $seccion, string $formato): \Symfony\Component\HttpFoundation\Response
    {
        $this->autorizar('auditoria');
        $datos = $this->validarFiltros($request);
        $filtros = array_filter(Arr::except($datos, ['per_page', 'page', 'detalle']), fn ($valor) => $valor !== null && $valor !== '');

        if ($seccion === 'seguridad') {
            $filtros['modulo'] = 'seguridad';
        }

        if ($seccion === 'historial') {
            $filtros['solo_cambios'] = true;
        }

        $registros = $this->servicio->obtenerExportacion($request->user(), $filtros, $formato === 'pdf' ? 500 : 5000);

        return app(\App\Services\AuditoriaReporteService::class)->descargar($registros, $formato, $seccion);
    }

    public function exportarRecurso(Request $request, int $id, string $formato): \Symfony\Component\HttpFoundation\Response
    {
        $this->autorizar('auditoria');
        $filtros = $this->servicio->filtrosRecurso($request->user(), $id);
        $registros = $this->servicio->obtenerExportacion($request->user(), $filtros, $formato === 'pdf' ? 500 : 5000);

        return app(\App\Services\AuditoriaReporteService::class)->descargar($registros, $formato, 'recurso');
    }

    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'buscar' => ['nullable', 'string', 'max:150'],
            'modulo' => ['nullable', 'string', 'max:100'],
            'accion' => ['nullable', 'string', 'max:100'],
            'resultado' => ['nullable', Rule::in(['Exitoso', 'Fallido', 'Denegado'])],
            'usuario_id' => ['nullable', 'regex:/^(sin_usuario|[1-9][0-9]{0,17})$/'],
            'entidad_id' => ['nullable', 'regex:/^(global|[1-9][0-9]{0,17})$/'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('fecha_desde'), ['after_or_equal:fecha_desde'])],
            'per_page' => ['nullable', 'integer', Rule::in([7, 10, 15])],
            'page' => ['nullable', 'integer', 'min:1'],
            'detalle' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public function detalle(Request $request, int $id): Response
    {
        $this->autorizar('auditoria');
        $registro = $this->servicio->obtenerDetalle($id, $request->user());
        return response()->view('auditoria.detalle', compact('registro'))->header('Cache-Control', 'no-store, private');
    }
}
