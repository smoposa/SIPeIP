<x-app-layout>
    <x-slot name="header">
        <div class="-mx-6 -mt-3 mb-1 bg-gray-100 px-6 py-1 text-xs text-gray-500">Auditoría / Resumen</div>
        <h2 class="text-xl text-gray-800"><span class="font-semibold">Auditoría |</span> Resumen</h2>
    </x-slot>
    <div class="min-w-0 space-y-3 px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-gray-500"><span>Actividades registradas en el sistema.</span><span>{{ $esGlobal ? 'Alcance global' : 'Alcance institucional' }} · Hora de Ecuador continental</span></div>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach([['total','Total de actividades','text-[#024687]','bi-list-check'],['exitosos','Exitosas','text-green-700','bi-check-circle'],['fallidos','Fallidas','text-red-700','bi-x-circle'],['denegados','Denegadas','text-amber-700','bi-shield-exclamation']] as [$clave,$titulo,$color,$icono])
                <a href="{{ route('auditoria.index', $clave === 'total' ? [] : ['resultado'=>['exitosos'=>'Exitoso','fallidos'=>'Fallido','denegados'=>'Denegado'][$clave]]) }}" class="rounded-md border border-gray-200 bg-white p-3 shadow-sm hover:bg-gray-50">
                    <div class="flex items-center justify-between text-xs text-gray-500"><span>{{ $titulo }}</span><i class="bi {{ $icono }} {{ $color }}"></i></div>
                    <div data-resumen="{{ $clave }}" class="mt-1 text-2xl font-semibold {{ $color }}">{{ number_format($resumen[$clave],0,',','.') }}</div>
                </a>
            @endforeach
        </div>
        <div class="grid gap-3 lg:grid-cols-2">
            <section class="rounded-md border border-gray-200 p-4">
                <h3 class="mb-3 text-sm font-semibold text-gray-700">Actividades por resultado</h3>
                @php
                    $total = $resumen['total'];
                    $exitos = $total ? $resumen['exitosos'] / $total * 100 : 0;
                    $fallos = $total ? $resumen['fallidos'] / $total * 100 : 0;
                @endphp
                <div class="flex flex-wrap items-center justify-center gap-6">
                    <div class="relative flex h-36 w-36 items-center justify-center rounded-full" style="background: {{ $total ? 'conic-gradient(#15803d 0% '.$exitos.'%, #dc2626 '.$exitos.'% '.($exitos+$fallos).'%, #d97706 '.($exitos+$fallos).'% 100%)' : '#e5e7eb' }}">
                        <div class="flex h-24 w-24 flex-col items-center justify-center rounded-full bg-white"><strong class="text-2xl text-gray-800">{{ $total }}</strong><span class="text-xs text-gray-500">Actividades</span></div>
                    </div>
                    <div class="space-y-2 text-sm text-gray-600">
                        @foreach([['exitosos','Exitosas','bg-green-700'],['fallidos','Fallidas','bg-red-600'],['denegados','Denegadas','bg-amber-600']] as [$clave,$titulo,$color])
                            <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm {{ $color }}"></span>{{ $titulo }}: {{ $resumen[$clave] }}</div>
                        @endforeach
                    </div>
                </div>
            </section>
            <section class="rounded-md border border-gray-200 p-4">
                <h3 class="mb-3 text-sm font-semibold text-gray-700">Actividades por módulo (principales 8)</h3>
                @forelse($modulos->take(8) as $modulo)
                    <a href="{{ route('auditoria.index',['modulo'=>$modulo->modulo]) }}" class="mb-2 block text-xs text-gray-600 hover:text-blue-700">
                        <div class="flex justify-between"><span>{{ ucfirst(str_replace('_',' ',$modulo->modulo)) }}</span><span>{{ $modulo->cantidad }}</span></div>
                        <div class="mt-1 h-2 rounded bg-gray-100"><div class="h-2 rounded bg-[#024687]" style="width:{{ $modulo->cantidad / max(1,$modulos->first()->cantidad)*100 }}%"></div></div>
                    </a>
                @empty<p class="py-8 text-center text-sm text-gray-500">Sin actividades registradas.</p>@endforelse
            </section>
        </div>
        <section class="rounded-md border border-gray-200 p-4">
            <h3 class="mb-3 text-sm font-semibold text-gray-700">Actividad de los últimos siete días</h3>
            @php $maximo = max(1,max(array_column($dias,'total'))); @endphp
            <svg viewBox="0 0 700 125" class="h-32 w-full" role="img" aria-label="Actividades por día durante los últimos siete días">
                <line x1="30" y1="95" x2="670" y2="95" stroke="#d1d5db"/>
                <polyline points="{{ implode(' ',array_map(fn($d,$i)=>(30+$i*106).','. (95-$d['total']/$maximo*72),$dias,array_keys($dias))) }}" fill="none" stroke="#024687" stroke-width="2"/>
                @foreach($dias as $i=>$dia)
                    @php $x=30+$i*106; $y=95-$dia['total']/$maximo*72; @endphp
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="#024687"/>
                    <text x="{{ $x }}" y="{{ $y-8 }}" text-anchor="middle" font-size="10" fill="#334155">{{ $dia['total'] }}</text>
                    <text x="{{ $x }}" y="114" text-anchor="middle" font-size="10" fill="#64748b">{{ $dia['fecha'] }}</text>
                @endforeach
            </svg>
        </section>
        <section class="rounded-md border border-gray-200 p-4">
            <div class="mb-2 flex justify-between"><h3 class="text-sm font-semibold text-gray-700">Últimas actividades</h3><a href="{{ route('auditoria.index') }}" class="text-xs text-blue-700 hover:underline">Ver bitácora general</a></div>
            <div class="overflow-x-auto"><table class="w-full text-xs"><thead class="bg-gray-100 text-gray-700"><tr>@foreach(['Fecha y hora','Usuario','Módulo','Acción','Resultado','Detalle'] as $titulo)<th class="px-2 py-2 text-center">{{ $titulo }}</th>@endforeach</tr></thead><tbody>
                @forelse($recientes as $registro)
                    <tr class="border-b border-gray-100 text-center"><td class="px-2 py-2 whitespace-nowrap">{{ $registro->created_at?->copy()->timezone('America/Guayaquil')->format('d/m/Y H:i:s') }}</td><td class="px-2 py-2">{{ $registro->usuario_nombre ?? 'Sin usuario identificado' }}</td><td>{{ ucfirst(str_replace('_',' ',$registro->modulo)) }}</td><td>{{ ucfirst(str_replace('_',' ',$registro->accion)) }}</td><td>{{ $registro->resultado }}</td><td><a class="text-blue-700 hover:underline" href="{{ route('auditoria.index',['detalle'=>$registro->id]) }}">Ver</a></td></tr>
                @empty<tr><td colspan="6" class="py-4 text-center text-gray-500">Sin actividades registradas.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
</x-app-layout>
