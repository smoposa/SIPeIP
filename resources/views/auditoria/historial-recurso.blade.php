<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl text-gray-800">Auditoría | Historial del recurso</h2>
    </x-slot>

    <div class="space-y-4 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('auditoria.detalle', $origen) }}" class="text-sm text-blue-700 hover:underline">Volver al detalle</a>
                <h3 class="text-lg font-semibold">{{ $filtros['recurso_tipo'] }} #{{ $filtros['recurso_id'] }}</h3>
                <p class="text-xs text-gray-500">{{ $registros->total() }} actividades · Ecuador continental · Solo lectura</p>
            </div>
            <div class="flex gap-2">
                @foreach (['excel' => 'Excel', 'pdf' => 'PDF'] as $formato => $nombre)
                    <a class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm" href="{{ route('auditoria.recurso.exportar', ['id' => $origen, 'formato' => $formato]) }}">{{ $nombre }}</a>
                @endforeach
            </div>
        </div>
        @foreach ($registros as $registro)
            <details class="rounded-md border border-gray-200 bg-white p-4" @if ($loop->first) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">
                    #{{ $registro->id }} · {{ ucfirst(str_replace('_', ' ', $registro->accion)) }} · {{ $registro->created_at?->copy()->timezone('America/Guayaquil')->format('d/m/Y H:i:s') }} · {{ $registro->usuario_nombre ?? 'Sin usuario' }}
                </summary>
                <div class="mt-3">
                    @include('auditoria.contenido-detalle', ['registro' => $registro])
                </div>
            </details>
        @endforeach
        <x-pagination :paginator="$registros" />
    </div>
</x-app-layout>
