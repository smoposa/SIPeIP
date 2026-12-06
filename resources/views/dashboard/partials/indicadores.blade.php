<!-- =====================================================
     INDICADORES PRINCIPALES
====================================================== -->

<section aria-labelledby="titulo-indicadores">

    <h2
        id="titulo-indicadores"
        class="mb-3 text-sm font-semibold text-gray-700"
    >
        Resumen institucional
    </h2>


    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

        @foreach ($tarjetas as $tarjeta)

            <a
                href="{{ route($tarjeta['ruta']) }}"
                class="group flex items-center justify-between gap-3
                       rounded-lg border border-gray-200 bg-white p-4
                       transition-colors duration-200
                       hover:border-[#024687]"
            >

                <!-- Información del indicador -->
                <div class="min-w-0">

                    <p class="text-xs text-gray-500">
                        {{ $tarjeta['nombre'] }}
                    </p>

                    <p class="mt-1 text-2xl font-semibold text-gray-800">
                        {{ number_format($tarjeta['total']) }}
                    </p>

                </div>


                <!-- Ícono del indicador -->
                <div
                    class="flex h-10 w-10 flex-shrink-0
                           items-center justify-center rounded-lg
                           bg-[#eef3f8] text-[#024687]"
                >

                    <i class="bi {{ $tarjeta['icono'] }} text-lg"></i>

                </div>

            </a>

        @endforeach

    </div>

</section>
