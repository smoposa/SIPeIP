<x-app-layout>
    <x-slot name="header"><h2 class="text-xl text-gray-800"><span class="font-semibold">Auditoría |</span> Detalle de actividad #{{ $registro->id }}</h2></x-slot>
    <div class="space-y-4 p-4">
        <a href="{{ route('auditoria.index') }}" class="inline-flex items-center gap-2 text-sm text-blue-700 hover:underline"><i class="bi bi-arrow-left"></i> Volver a auditoría</a>
        @include('auditoria.contenido-detalle')
    </div>
</x-app-layout>
