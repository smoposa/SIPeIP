<x-app-layout>
    <x-slot name="header">
        <div class="-mx-6 -mt-3 mb-1 bg-gray-100 px-6 py-1 text-xs text-gray-500">Auditoría</div>
        <h2 class="text-xl text-gray-800"><span class="font-semibold">Auditoría |</span> {{ match ($seccion) { 'seguridad' => 'Accesos y seguridad', 'historial' => 'Historial de cambios', default => 'Bitácora general' } }}</h2>
    </x-slot>
    @php
        $etiqueta = fn ($texto) => ucfirst(str_replace('_', ' ', $texto));
        $clasesResultado = ['Exitoso' => 'text-green-700', 'Fallido' => 'text-red-700', 'Denegado' => 'text-amber-700'];
    @endphp
    <div class="min-w-0 space-y-3 px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-gray-500">{{ match ($seccion) { 'seguridad' => 'Consulte accesos, cierres de sesión e incidentes de seguridad.', 'historial' => 'Consulte los cambios registrados en los datos del sistema.', default => 'Consulte el historial de actividades. Información de solo lectura.' } }}</p>
            <span class="text-xs text-gray-500"><i class="bi bi-shield-check"></i> {{ $esGlobal ? 'Alcance global' : 'Alcance institucional' }} · Hora de Ecuador continental</span>
        </div>
        @if($errors->any())
            <div role="alert" class="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach([['total','Total de actividades','text-[#024687]','bi-list-check'],['exitosos','Exitosas','text-green-700','bi-check-circle'],['fallidos','Fallidas','text-red-700','bi-x-circle'],['denegados','Denegadas','text-amber-700','bi-shield-exclamation']] as [$clave,$titulo,$color,$icono])
                <div class="rounded-md border border-gray-200 bg-white p-3 shadow-sm">
                    <div class="flex items-center justify-between gap-2 text-xs text-gray-500"><span>{{ $titulo }}</span><i class="bi {{ $icono }} {{ $color }}" aria-hidden="true"></i></div>
                    <div class="mt-1 text-2xl font-semibold {{ $color }}" data-resumen="{{ $clave }}">{{ number_format($resumen[$clave], 0, ',', '.') }}</div>
                </div>
            @endforeach
        </div>
        <form method="GET" action="{{ route($rutaConsulta) }}" class="rounded-md border border-gray-200 bg-white p-3">
            <div class="grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-5">
                <label class="col-span-2 block text-xs font-medium text-gray-600">Buscar
                    <input name="buscar" maxlength="150" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Usuario, entidad, descripción o recurso" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                </label>
                @foreach(['modulo'=>['Módulo',$seccion === 'historial' ? $opciones['modulos']->reject(fn ($m) => $m === 'seguridad') : $opciones['modulos']], 'accion'=>['Acción',$opciones['acciones']], 'resultado'=>['Resultado',['Exitoso','Fallido','Denegado']]] as $campo => [$titulo,$lista])
                    @continue($campo === 'modulo' && $seccion === 'seguridad')
                    <label class="block text-xs font-medium text-gray-600">{{ $titulo }}
                        <select name="{{ $campo }}" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            <option value="">Todos</option>
                            @foreach($lista as $valor)<option value="{{ $valor }}" @selected(($filtros[$campo] ?? '') === $valor)>{{ $etiqueta($valor) }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
                @if($esGlobal)
                    <label class="block text-xs font-medium text-gray-600">Entidad
                        <select name="entidad_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            <option value="">Todas</option>
                            <option value="global" @selected(($filtros['entidad_id'] ?? '') === 'global')>Alcance global</option>
                            @foreach($opciones['entidades'] as $entidad)
                                <option value="{{ $entidad->entidad_id }}" @selected((string)($filtros['entidad_id'] ?? '') === (string)$entidad->entidad_id)>{{ $entidad->nombre ?? 'Entidad '.$entidad->entidad_id }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="block text-xs font-medium text-gray-600">Usuario
                    <select name="usuario_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                        <option value="">Todos</option>
                        <option value="sin_usuario" @selected(($filtros['usuario_id'] ?? '') === 'sin_usuario')>Sin usuario identificado</option>
                        @foreach($opciones['usuarios'] as $usuario)
                            <option value="{{ $usuario->usuario_id }}" @selected((string)($filtros['usuario_id'] ?? '') === (string)$usuario->usuario_id)>{{ $usuario->nombre ?? 'Usuario '.$usuario->usuario_id }} (#{{ $usuario->usuario_id }})</option>
                        @endforeach
                    </select>
                </label>
                @foreach(['fecha_desde'=>'Desde','fecha_hasta'=>'Hasta'] as $campo => $titulo)
                    <label class="block text-xs font-medium text-gray-600">{{ $titulo }}
                        <input type="date" name="{{ $campo }}" value="{{ $filtros[$campo] ?? '' }}" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    </label>
                @endforeach
                <label class="block text-xs font-medium text-gray-600">Registros por página
                    <select name="per_page" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                        @foreach([7,10,15] as $cantidad)<option value="{{ $cantidad }}" @selected($registros->perPage() === $cantidad)>{{ $cantidad }}</option>@endforeach
                    </select>
                </label>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                <span class="mr-auto text-xs text-gray-500">Resumen correspondiente a los filtros aplicados.</span>
                @foreach (['excel' => 'Excel', 'pdf' => 'PDF'] as $formato => $nombre)
                    <a href="{{ route('auditoria.exportar', ['seccion' => $seccion, 'formato' => $formato, ...$filtros]) }}"
                       class="rounded-md border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-100">
                        <i class="bi {{ $formato === 'excel' ? 'bi-file-earmark-excel text-green-700' : 'bi-file-earmark-pdf text-red-700' }}"></i>
                        {{ $nombre }}
                    </a>
                @endforeach
                <a href="{{ route($rutaConsulta) }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100">Limpiar</a>
                <button type="submit" class="rounded-md bg-[#024687] px-4 py-1.5 text-sm font-medium text-white hover:bg-blue-800"><i class="bi bi-funnel"></i> Filtrar</button>
            </div>
        </form>
        <div class="rounded-md border border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="border-b border-gray-200 bg-gray-100 text-gray-700">
                        <tr>
                            @foreach(['Fecha y hora','Usuario / rol','Entidad','Módulo','Acción','Resultado','Detalle'] as $titulo)<th scope="col" class="px-2 py-2 text-center font-semibold">{{ $titulo }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registros as $registro)
                            <tr class="border-b border-gray-100 text-center hover:bg-gray-50" data-auditoria-id="{{ $registro->id }}">
                                <td class="whitespace-nowrap px-2 py-2 text-gray-700">{{ $registro->created_at?->copy()->timezone('America/Guayaquil')->format('d/m/Y') }}<br>{{ $registro->created_at?->copy()->timezone('America/Guayaquil')->format('H:i:s') }}</td>
                                <td class="px-2 py-2"><span class="font-medium text-gray-800">{{ $registro->usuario_nombre ?? 'Sin usuario identificado' }}</span><div class="text-gray-500">{{ $registro->rol_nombre ?? $registro->rol_codigo ?? '—' }}</div></td>
                                <td class="max-w-48 break-words px-2 py-2 text-gray-600">{{ $registro->entidad_nombre ?? ($registro->entidad_id ? 'Entidad '.$registro->entidad_id : 'Global') }}</td>
                                <td class="px-2 py-2 text-gray-700">{{ $etiqueta($registro->modulo) }}</td>
                                <td class="px-2 py-2 text-gray-700">{{ $etiqueta($registro->accion) }}</td>
                                <td class="whitespace-nowrap px-2 py-2 font-medium {{ $clasesResultado[$registro->resultado] ?? 'text-gray-700' }}">{{ $registro->resultado }}</td>
                                <td class="px-2 py-2"><a href="{{ route($rutaConsulta, [...$parametros, 'detalle' => $registro->id]) }}" aria-label="Ver detalle de auditoría {{ $registro->id }}" class="inline-flex items-center gap-1 text-blue-700 hover:underline"><i class="bi bi-eye"></i> Ver</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron actividades con los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$registros" />
        </div>
    </div>
    @if($detalle)
        <dialog id="panelAuditoria" aria-labelledby="tituloPanelAuditoria" class="bg-white p-0 shadow-xl" style="position:fixed;inset:0 0 0 auto;margin:0 0 0 auto;width:min(100%,760px);height:100dvh;max-width:100%;max-height:none;border:0;">
            <div class="flex h-full flex-col">
                <div class="flex shrink-0 items-center justify-between gap-3 border-b border-gray-200 px-5 py-4">
                    <div><h2 id="tituloPanelAuditoria" class="text-xl font-semibold text-gray-800">Detalle de actividad #{{ $detalle->id }}</h2><p class="text-xs text-gray-500">Registro histórico · Solo lectura</p></div>
                    <a id="cerrarPanelAuditoria" href="{{ route($rutaConsulta, $parametros) }}" aria-label="Cerrar panel" class="rounded p-2 text-gray-600 hover:bg-gray-100"><i class="bi bi-x-lg"></i></a>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-5">@include('auditoria.contenido-detalle', ['registro' => $detalle])</div>
                <div class="shrink-0 border-t border-gray-200 p-4 text-right"><a href="{{ route($rutaConsulta, $parametros) }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cerrar</a></div>
            </div>
        </dialog>
        <noscript><div class="p-4"><a class="text-blue-700 underline" href="{{ route('auditoria.detalle', $detalle->id) }}">Abrir detalle de actividad</a></div></noscript>
        <script>
            (() => {
                const panel = document.getElementById('panelAuditoria');
                const cerrar = document.getElementById('cerrarPanelAuditoria');
                if (typeof panel.showModal === 'function') panel.showModal(); else panel.setAttribute('open', '');
                panel.addEventListener('cancel', event => { event.preventDefault(); window.location.assign(cerrar.href); });
            })();
        </script>
    @endif
</x-app-layout>
