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

            <article
                class="flex flex-col rounded-lg
                       border border-gray-200 bg-white p-5"
            >

                <!-- Encabezado del gráfico -->
                <div>

                    <h3 class="text-sm font-semibold text-gray-800">
                        {{ $grafico['titulo'] }}
                    </h3>

                    <p class="mt-1 text-xs text-gray-500">
                        {{ $grafico['descripcion'] }}
                    </p>

                </div>


                <!-- =====================================
                     GRÁFICO CIRCULAR
                ====================================== -->

                @if ($loop->first)

                    <div
                        class="flex min-h-[170px] flex-1 flex-wrap
                               items-center justify-center gap-6 py-4"
                    >

                        <!-- Anillo estadístico -->
                        <div
                            class="relative h-32 w-32 shrink-0 rounded-full"
                            style="background: {{ $grafico['gradiente'] }}"
                            aria-hidden="true"
                        >

                            <div
                                class="absolute inset-3 flex flex-col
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
                        <div class="min-w-[140px] max-w-[240px] flex-1 space-y-3">

                            @forelse ($grafico['datos'] as $dato)

                                <div class="flex items-center gap-2">

                                    <span
                                        class="h-2 w-2 shrink-0 rounded-full"
                                        style="background-color: {{ $dato['color'] }}"
                                    ></span>

                                    <span class="flex-1 text-xs text-gray-600">
                                        {{ $dato['nombre'] }}
                                    </span>

                                    <span class="text-xs font-semibold text-gray-800">
                                        {{ number_format($dato['total']) }}
                                    </span>

                                    <span class="w-12 text-right text-xs text-gray-500">
                                        {{ $dato['porcentaje'] }} %
                                    </span>

                                </div>

                            @empty

                                <p class="text-xs text-gray-500">
                                    No existen registros disponibles.
                                </p>

                            @endforelse

                        </div>

                    </div>


                <!-- =====================================
                     GRÁFICO DE BARRAS HORIZONTALES
                ====================================== -->

                @else

                    <div
                        class="flex min-h-[170px] flex-1
                               flex-col justify-center gap-4 py-4"
                    >

                        @forelse ($grafico['datos'] as $dato)

                            <div>

                                <!-- Nombre y valor -->
                                <div class="mb-2 flex items-center justify-between">

                                    <span class="text-xs text-gray-600">
                                        {{ $dato['nombre'] }}
                                    </span>

                                    <div class="flex items-center gap-3">

                                        <span class="text-xs font-semibold text-gray-800">
                                            {{ number_format($dato['total']) }}
                                        </span>

                                        <span class="w-12 text-right text-xs text-gray-500">
                                            {{ $dato['porcentaje'] }} %
                                        </span>

                                    </div>

                                </div>


                                <!-- Barra de distribución -->
                                <div
                                    class="h-2 overflow-hidden
                                           rounded-full bg-gray-100"
                                >

                                    <div
                                        class="h-full rounded-full"
                                        style="
                                            width: {{ $dato['porcentaje'] }}%;
                                            background-color: {{ $dato['color'] }};
                                        "
                                    ></div>

                                </div>

                            </div>

                        @empty

                            <!-- Estado sin información -->
                            <div class="flex flex-col items-center justify-center py-4">

                                <i class="bi bi-bar-chart text-3xl text-gray-300"></i>

                                <p class="mt-2 text-sm text-gray-500">
                                    No existen registros disponibles.
                                </p>

                                <p class="mt-1 text-center text-xs text-gray-400">
                                    Las estadísticas aparecerán al incorporar registros.
                                </p>

                            </div>

                        @endforelse

                    </div>

                @endif


                <!-- =====================================
                     RESUMEN INFERIOR
                ====================================== -->

                <div
                    class="mt-auto flex items-center justify-between
                           border-t border-gray-100 pt-3"
                >

                    <span class="text-xs text-gray-500">
                        Total de registros
                    </span>

                    <span class="text-sm font-semibold text-gray-800">
                        {{ number_format($grafico['total']) }}
                    </span>

                </div>

            </article>

        @endforeach

    </div>

</section>
