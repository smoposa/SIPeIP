<!-- =====================================================
     GRÁFICOS ESTADÍSTICOS
====================================================== -->

<section aria-labelledby="titulo-graficos">

    <h2
        id="titulo-graficos"
        class="mb-3 text-sm font-semibold text-gray-700"
    >
        Estadísticas
    </h2>


    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

        @foreach ($graficos as $grafico)

            <article class="rounded-lg border border-gray-200 bg-white p-5">

                <!-- Encabezado -->
                <div>

                    <h3 class="text-sm font-semibold text-gray-800">
                        {{ $grafico['titulo'] }}
                    </h3>

                    <p class="mt-1 text-xs text-gray-500">
                        {{ $grafico['descripcion'] }}
                    </p>

                </div>


                <div class="mt-5 flex flex-wrap items-center justify-center gap-6">

                    <!-- Gráfico circular -->
                    <div
                        class="relative flex h-36 w-36 shrink-0
                            items-center justify-center rounded-full"
                        style="background: {{ $grafico['gradiente'] }}"
                        aria-hidden="true"
                    >

                        <div
                            class="absolute inset-4 flex flex-col
                                items-center justify-center
                                rounded-full bg-white"
                        >

                            <span class="text-2xl font-semibold text-gray-800">
                                {{ number_format($grafico['total']) }}
                            </span>

                            <span class="text-xs text-gray-500">
                                Total
                            </span>

                        </div>

                    </div>



                    <!-- Leyenda del gráfico -->
                    <div class="min-w-[140px] flex-1 space-y-3">

                        @forelse ($grafico['datos'] as $dato)

                            <div>

                                <div class="flex items-center justify-between gap-3">

                                    <div class="flex items-center gap-2">

                                        <span
                                            class="h-2 w-2 flex-shrink-0 rounded-full"
                                            style="background-color: {{ $dato['color'] }}"
                                        ></span>

                                        <span class="text-xs text-gray-600">
                                            {{ $dato['nombre'] }}
                                        </span>

                                    </div>

                                    <span class="text-xs font-semibold text-gray-800">
                                        {{ number_format($dato['total']) }}
                                    </span>

                                </div>

                                <div class="mt-1 text-right text-[10px] text-gray-400">
                                    {{ $dato['porcentaje'] }} %
                                </div>

                            </div>

                        @empty

                            <p class="text-sm text-gray-500">
                                No existen registros disponibles.
                            </p>

                        @endforelse

                    </div>

                </div>

            </article>

        @endforeach

    </div>

</section>
