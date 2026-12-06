<!-- =====================================================
     REGISTROS RECIENTES
====================================================== -->

<section aria-labelledby="titulo-recientes">

    <article
        class="overflow-hidden rounded-lg
               border border-gray-200 bg-white"
    >

        <!-- =============================================
             ENCABEZADO
        ============================================== -->

        <div
            class="flex items-center justify-between
                   border-b border-gray-100 px-5 py-4"
        >

            <div>

                <h2
                    id="titulo-recientes"
                    class="text-sm font-semibold text-gray-800"
                >
                    Registros recientes
                </h2>

                <p class="mt-1 text-xs text-gray-500">
                    Últimos registros incorporados al sistema
                </p>

            </div>

            <i
                class="bi bi-clock-history text-lg text-gray-400"
                aria-hidden="true"
            ></i>

        </div>


        <!-- =============================================
             LISTADO DE REGISTROS
        ============================================== -->

        <div class="divide-y divide-gray-100">

            @forelse ($recientes as $registro)

                <a
                    href="{{ $registro['ruta'] }}"
                    class="group flex items-center gap-3
                           px-5 py-3 transition-colors
                           duration-150 hover:bg-gray-50
                           focus-visible:bg-gray-50
                           focus-visible:outline-none"
                >

                    <!-- Ícono del registro -->
                    <div
                        class="flex h-9 w-9 shrink-0
                               items-center justify-center
                               rounded-md bg-[#024687]/5
                               text-[#024687]"
                    >

                        <i
                            class="bi {{ $registro['icono'] }} text-base"
                            aria-hidden="true"
                        ></i>

                    </div>


                    <!-- Información del registro -->
                    <div class="min-w-0 flex-1">

                        <p
                            class="truncate text-sm font-medium
                                   text-gray-700 transition-colors
                                   group-hover:text-[#024687]"
                            title="{{ $registro['nombre'] }}"
                        >
                            {{ $registro['nombre'] }}
                        </p>

                        <p class="mt-0.5 truncate text-xs text-gray-500">
                            {{ $registro['descripcion'] }}
                        </p>

                    </div>


                    <!-- Fecha y hora del registro -->
                    <div class="shrink-0 text-right">

                        @if ($registro['fecha'])

                            <p class="text-xs text-gray-600 tabular-nums">
                                {{ $registro['fecha']->format('d/m/Y') }}
                            </p>

                            <p class="mt-0.5 text-xs text-gray-400 tabular-nums">
                                {{ $registro['fecha']->format('H:i') }}
                            </p>

                        @else

                            <p class="text-xs text-gray-400">
                                Sin fecha
                            </p>

                        @endif

                    </div>


                    <!-- Indicador de navegación -->
                    <i
                        class="bi bi-chevron-right ml-1
                               hidden text-xs text-gray-400
                               transition-colors
                               group-hover:text-[#024687]
                               sm:block"
                        aria-hidden="true"
                    ></i>

                </a>

            @empty

                <!-- =====================================
                     ESTADO SIN REGISTROS
                ====================================== -->

                <div
                    class="flex flex-col items-center
                           justify-center px-5 py-8 text-center"
                >

                    <div
                        class="flex h-12 w-12 items-center
                               justify-center rounded-full bg-gray-50"
                    >

                        <i
                            class="bi bi-inbox text-2xl text-gray-300"
                            aria-hidden="true"
                        ></i>

                    </div>

                    <p class="mt-3 text-sm font-medium text-gray-600">
                        No hay registros recientes
                    </p>

                    <p class="mt-1 text-xs text-gray-400">
                        Los nuevos registros aparecerán en esta sección.
                    </p>

                </div>

            @endforelse

        </div>

    </article>

</section>
