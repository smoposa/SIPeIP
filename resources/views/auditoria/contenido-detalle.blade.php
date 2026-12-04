@php
    $antes = $registro->valores_anteriores ?? [];
    $despues = $registro->valores_nuevos ?? [];
    $campos = array_unique(array_merge(array_keys($antes), array_keys($despues)));
    $formatear = function ($valores, $campo) {
        if (!array_key_exists($campo, $valores)) return '—';
        $valor = $valores[$campo];
        if ($valor === null) return 'Sin valor';
        if (is_bool($valor)) return $valor ? 'Sí' : 'No';
        return is_scalar($valor) ? (string)$valor : json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    };
@endphp
<div class="space-y-4 text-sm">
    @if (!request()->routeIs('auditoria.recurso') && $registro->modulo !== 'seguridad' && $registro->recurso_tipo !== null && $registro->recurso_tipo !== '' && $registro->recurso_id !== null && $registro->recurso_id !== '')
        <a href="{{ route('auditoria.recurso', $registro->id) }}" class="inline-flex items-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-sm text-blue-700 hover:bg-gray-100">
            <i class="bi bi-clock-history"></i> Ver historial del recurso
        </a>
    @endif
    <div class="rounded-md border border-gray-200 bg-gray-50 p-3">
        <p class="font-medium text-gray-800">{{ $registro->descripcion }}</p>
        <p class="mt-1 text-xs text-gray-500">{{ $registro->created_at?->copy()->timezone('America/Guayaquil')->format('d/m/Y H:i:s') }} · Ecuador continental</p>
    </div>
    <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach(['Usuario'=>$registro->usuario_nombre ?? 'Sin usuario identificado','ID de usuario'=>$registro->usuario_id,'Rol'=>$registro->rol_nombre ?? $registro->rol_codigo,'Código de rol'=>$registro->rol_codigo,'Entidad afectada'=>$registro->entidad_nombre ?? ($registro->entidad_id ? 'Entidad '.$registro->entidad_id : 'Global'),'ID de entidad'=>$registro->entidad_id,'Entidad del usuario (ID)'=>$registro->usuario_entidad_id,'Módulo'=>ucfirst(str_replace('_',' ',$registro->modulo)),'Acción'=>ucfirst(str_replace('_',' ',$registro->accion)),'Resultado'=>$registro->resultado,'Tipo de recurso'=>$registro->recurso_tipo,'ID del recurso'=>$registro->recurso_id,'Origen'=>$registro->origen,'Dirección IP'=>$registro->direccion_ip] as $titulo=>$valor)
            <div class="min-w-0 border-b border-gray-100 pb-2"><dt class="text-xs text-gray-500">{{ $titulo }}</dt><dd class="mt-1 break-words font-medium text-gray-800">{{ $valor ?? '—' }}</dd></div>
        @endforeach
    </dl>
    <div><h3 class="mb-2 font-semibold text-gray-800">Valores anteriores y nuevos</h3>
        @if(count($campos))
            <div class="overflow-hidden rounded-md border border-gray-200">
                <table class="w-full table-fixed text-xs">
                    <thead class="bg-gray-100 text-gray-700"><tr><th class="w-1/4 p-2 text-left">Campo</th><th class="p-2 text-left">Anterior</th><th class="p-2 text-left">Nuevo</th></tr></thead>
                    <tbody>
                        @foreach($campos as $campo)
                            <tr class="border-t border-gray-200 align-top"><th scope="row" class="break-words p-2 text-left font-medium text-gray-700">{{ ucfirst(str_replace('_',' ',$campo)) }}<div class="mt-1 text-xs font-normal text-gray-500">{{ !array_key_exists($campo, $antes) ? 'Agregado' : (!array_key_exists($campo, $despues) ? 'Retirado' : ($antes[$campo] === $despues[$campo] ? 'Sin cambio' : 'Modificado')) }}</div></th><td class="whitespace-pre-wrap break-words bg-red-50 p-2 text-gray-800">{{ $formatear($antes,$campo) }}</td><td class="whitespace-pre-wrap break-words bg-green-50 p-2 text-gray-800">{{ $formatear($despues,$campo) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="rounded-md bg-gray-50 p-3 text-gray-500">Esta actividad no contiene valores anteriores ni nuevos.</p>
        @endif
    </div>
    <div><h3 class="mb-1 font-medium text-gray-700">Agente de usuario</h3><p class="break-all rounded-md bg-gray-50 p-3 text-xs text-gray-600">{{ $registro->agente_usuario ?: 'No disponible' }}</p></div>
</div>
