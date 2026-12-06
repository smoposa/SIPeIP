@php
    $usuario = Auth::user();

    $nombreCompleto = trim(
        ($usuario->nombres ?? '') . ' ' .
        ($usuario->apellidos ?? '')
    ) ?: $usuario->name;

    $iniciales = mb_strtoupper(
        mb_substr(
            trim($usuario->nombres ?? '') ?: $usuario->name,
            0,
            1
        ) .
        mb_substr(
            trim($usuario->apellidos ?? '') ?: '',
            0,
            1
        )
    );

    $nombreRol = $usuario->rol?->nombre ?? 'Sin rol asignado';
@endphp


<!-- =====================================================
     BARRA SUPERIOR
====================================================== -->

<nav
    class="relative z-40 flex-shrink-0
           border-b border-[#023b72] bg-[#024687]"
>

    <div class="px-4 sm:px-5">

        <div class="flex h-14 items-center justify-between gap-3">


            <!-- =============================================
                 FECHA Y HORA
            ============================================== -->

            <div class="flex items-center gap-3 text-xs text-white">

                <!-- Fecha actual -->
                <div class="flex items-center gap-2">

                    <i
                        class="bi bi-calendar3 text-sm"
                        aria-hidden="true"
                    ></i>

                    <span
                        id="fechaActual"
                        class="whitespace-nowrap tabular-nums"
                    ></span>

                </div>


                <!-- Separador -->
                <div
                    class="hidden h-4 w-px bg-white/25 sm:block"
                    aria-hidden="true"
                ></div>


                <!-- Hora actual -->
                <div class="hidden items-center gap-2 sm:flex">

                    <i
                        class="bi bi-clock text-sm"
                        aria-hidden="true"
                    ></i>

                    <span
                        id="horaActual"
                        class="whitespace-nowrap tabular-nums"
                    ></span>

                </div>

            </div>


            <!-- =============================================
                 USUARIO AUTENTICADO
            ============================================== -->

            <div class="flex min-w-0 items-center">

                <x-dropdown align="right" width="48">

                    <x-slot name="trigger">

                        <button
                            type="button"
                            class="flex min-w-0 items-center gap-3
                                   rounded-md px-2 py-1.5
                                   text-white transition-colors
                                   duration-200 hover:bg-white/10
                                   focus-visible:outline-none
                                   focus-visible:ring-2
                                   focus-visible:ring-white/50"
                            aria-label="Abrir menú de usuario"
                        >

                            <!-- Avatar del usuario -->
                            <div
                                class="flex h-9 w-9 shrink-0
                                       items-center justify-center
                                       rounded-full bg-white/15
                                       text-sm font-semibold text-white"
                                aria-hidden="true"
                            >
                                {{ $iniciales }}
                            </div>


                            <!-- Nombre y rol -->
                            <div class="hidden min-w-0 text-left sm:block">

                                <p
                                    class="max-w-[240px] truncate
                                           text-sm font-semibold
                                           leading-tight text-white"
                                >
                                    {{ $nombreCompleto }}
                                </p>

                                <p
                                    class="mt-0.5 max-w-[240px] truncate
                                           text-[11px] leading-tight
                                           text-white/80"
                                >
                                    {{ $nombreRol }}
                                </p>

                            </div>


                            <!-- Flecha del menú -->
                            <i
                                class="bi bi-chevron-down
                                       ml-1 shrink-0 text-xs text-white/80"
                                aria-hidden="true"
                            ></i>

                        </button>

                    </x-slot>


                    <!-- =====================================
                         MENÚ DESPLEGABLE
                    ====================================== -->

                    <x-slot name="content">

                        <!-- Información del usuario -->
                        <div class="border-b border-gray-100 px-4 py-3">

                            <p class="truncate text-sm font-semibold text-gray-800">
                                {{ $nombreCompleto }}
                            </p>

                            <p class="mt-1 truncate text-xs text-gray-500">
                                {{ $usuario->email }}
                            </p>

                        </div>


                        <!-- Mi perfil -->
                        <x-dropdown-link :href="route('profile.edit')">

                            <span class="flex items-center gap-3">

                                <i class="bi bi-person text-[#024687]"></i>

                                Mi perfil

                            </span>

                        </x-dropdown-link>


                        <!-- Cerrar sesión -->
                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                        >

                            @csrf

                            <button
                                type="submit"
                                class="flex w-full items-center gap-3
                                       px-4 py-2 text-left text-sm
                                       text-[#c43d3d]
                                       transition-colors duration-200
                                       hover:bg-red-50
                                       focus-visible:bg-red-50
                                       focus-visible:outline-none"
                            >

                                <i class="bi bi-box-arrow-right"></i>

                                Cerrar sesión

                            </button>

                        </form>

                    </x-slot>

                </x-dropdown>

            </div>

        </div>

    </div>

</nav>


<!-- =====================================================
     ACTUALIZACIÓN DE FECHA Y HORA
====================================================== -->

<script>
    (() => {

        const fechaActual = document.getElementById('fechaActual');
        const horaActual = document.getElementById('horaActual');

        function actualizarFechaHora() {

            const ahora = new Date();

            fechaActual.textContent = ahora.toLocaleDateString(
                'es-EC',
                {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                }
            );

            horaActual.textContent = ahora.toLocaleTimeString(
                'es-EC',
                {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: true
                }
            );

        }

        actualizarFechaHora();

        setInterval(actualizarFechaHora, 1000);

    })();
</script>
