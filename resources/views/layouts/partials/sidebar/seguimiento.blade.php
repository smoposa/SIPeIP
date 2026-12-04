<!-- =====================================================
     MÓDULO DE SEGUIMIENTO
====================================================== -->

@if (
    puedeVer('avances')
    || puedeVer('presupuestos')
)

    @php
        $seguimientoActivo = request()->routeIs(
            'avances.*',
            'presupuestos.*'
        );

        $submenusSeguimiento = [
            [
                'nombre' => 'Avances',
                'modulo' => 'avances',
                'ruta'   => 'avances.listar',
                'patron' => 'avances.*',
            ],
            [
                'nombre' => 'Presupuestos',
                'modulo' => 'presupuestos',
                'ruta'   => 'presupuestos.listar',
                'patron' => 'presupuestos.*',
            ],
        ];
    @endphp


    <div
        x-data="{
            abierto: {{ $seguimientoActivo ? 'true' : 'false' }}
        }"
    >

        <!-- Módulo principal -->
        <button
            type="button"
            title="Seguimiento"
            @click="
                sidebarCollapsed
                    ? (sidebarCollapsed = false, abierto = true)
                    : (abierto = !abierto)
            "
            :aria-expanded="abierto && !sidebarCollapsed"
            class="w-full {{ $seguimientoActivo
                ? 'sidebar-link-active'
                : 'sidebar-link' }}"
            :class="sidebarCollapsed
                ? '!justify-center !gap-0 !px-0'
                : ''"
        >

            <!-- Ícono principal -->
            <i
                class="bi bi-clipboard-check flex-shrink-0"
                aria-hidden="true"
            ></i>

            <!-- Nombre del módulo -->
            <span
                x-show="!sidebarCollapsed"
                x-cloak
                class="flex-1 text-left whitespace-nowrap"
            >
                Seguimiento
            </span>

            <!-- Flecha desplegable -->
            <i
                x-show="!sidebarCollapsed"
                x-cloak
                class="bi"
                :class="abierto
                    ? 'bi-chevron-up'
                    : 'bi-chevron-down'"
                aria-hidden="true"
            ></i>

        </button>


        <!-- =================================================
             SUBMENÚS DE SEGUIMIENTO
        ================================================== -->

        <div
            x-show="abierto && !sidebarCollapsed"
            x-cloak
            class="space-y-0.5 py-1"
        >

            @foreach ($submenusSeguimiento as $submenu)

                @if (puedeVer($submenu['modulo']))

                    <a
                        href="{{ route($submenu['ruta']) }}"
                        title="{{ $submenu['nombre'] }}"
                        @if (request()->routeIs($submenu['patron']))
                            aria-current="page"
                        @endif
                        class="block py-2 pl-9 pr-3 text-xs
                            {{ request()->routeIs($submenu['patron'])
                                ? 'bg-blue-100 font-semibold text-[#024687]'
                                : 'text-gray-700 hover:bg-gray-200' }}"
                    >

                        {{ $submenu['nombre'] }}

                    </a>

                @endif

            @endforeach

        </div>

    </div>

@endif