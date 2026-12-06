<!-- =====================================================
     REGISTROS RECIENTES
====================================================== -->

<section
    class="rounded-lg border border-gray-200 bg-white p-5"
    aria-labelledby="titulo-actividad"
>

    <!-- Encabezado -->
    <div class="flex items-center justify-between gap-3">

        <div>

            <h2
                id="titulo-actividad"
                class="text-sm font-semibold text-gray-800"
            >
                Registros recientes
            </h2>

            <p class="mt-1 text-xs text-gray-500">
                Últimos registros incorporados en tu entidad.
            </p>

        </div>

        <i class="bi bi-clock-history text-lg text-gray-400"></i>

    </div>


    <!-- Listado de registros -->
    <div class="mt-3 divide-y divide-gray-100">

        @forelse ($recientes as $registro)

            <a
                href="{{ $registro['ruta'] }}"
                class="group flex items-center gap-3
                       rounded-md px-2 py-3
                       transition-colors duration-200
                       hover:bg-gray-50"
            >

                <!-- Ícono -->
                <div
                    class="flex h-9 w-9 flex-shrink-0
                           items-center justify-center rounded-lg
                           bg-[#eef3f8] text-[#024687]"
                >

                    <i class="bi {{ $registro['icono'] }}"></i>

                </div>


                <!-- Información del registro -->
                <div class="min-w-0 flex-1">

                    <p
                        class="truncate text-sm font-medium
                               text-gray-700 group-hover:text-[#024687]"
                    >
                        {{ $registro['nombre'] }}
                    </p>

                    <p class="mt-0.5 text-xs text-gray-500">
                        {{ $registro['descripcion'] }}
                    </p>

                </div>


                <!-- Fecha -->
                <span class="flex-shrink-0 text-xs text-gray-400">
                    {{ $registro['fecha']?->format('d/m/Y') ?? '—' }}
                </span>

                <i class="bi bi-chevron-right text-xs text-gray-400"></i>

            </a>

        @empty

            <!-- Estado sin información -->
            <div class="flex flex-col items-center justify-center py-7">

                <i class="bi bi-inbox text-3xl text-gray-300"></i>

                <p class="mt-2 text-sm text-gray-500">
                    No hay registros recientes.
                </p>

            </div>

        @endforelse

    </div>

</section>
