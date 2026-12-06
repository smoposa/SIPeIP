
<x-app-layout>

    <div class="min-h-full bg-gray-50 px-4 py-5 sm:px-6">

        <div class="mx-auto max-w-[1600px] space-y-5">

            <!-- Bienvenida -->
            @include('dashboard.partials.bienvenida')


            <!-- Indicadores principales -->
            @if (count($tarjetas))

                @include('dashboard.partials.indicadores')

            @endif


            <!-- Gráficos estadísticos -->
            @if (count($graficos))

                @include('dashboard.partials.graficos')

            @endif


            <!-- Registros recientes -->
            @include('dashboard.partials.actividad-reciente')

        </div>

    </div>

</x-app-layout>
