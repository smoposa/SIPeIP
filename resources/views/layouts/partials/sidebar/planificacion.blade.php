<!-- =====================================================
     MÓDULO DE PLANIFICACIÓN INSTITUCIONAL
====================================================== -->

@if (
    puedeVer('planes')
    || puedeVer('objetivos')
    || puedeVer('metas')
    || puedeVer('indicadores')
)

    @php
        $planificacionActiva = request()->routeIs(
            'planes.*',
            'objetivos.*',
            'metas.*',
            'indicadores.*'
        );

        $submenusPlanificacion = [
            [
                'nombre' => 'Planes',
                'modulo' => 'planes',
                'ruta'   => 'planes.listar',
                'patron' => 'planes.*',
            ],
            [
                'nombre' => 'Objetivos',
                'modulo' => 'objetivos',
                'ruta'   => 'objetivos.listar',
                'patron' => 'objetivos.*',
            ],
            [
                'nombre' => 'Metas',
                'modulo' => 'metas',
                'ruta'   => 'metas.listar',
                'patron' => 'metas.*',
            ],
            [
                'nombre' => 'Indicadores',
                'modulo' => 'indicadores',
                'ruta'   => 'indicadores.listar',
                'patron' => 'indicadores.*',
            ],
        ];
    @endphp


    <div
        x-data="{
            abierto: {{ $planificacionActiva ? 'true' : 'false' }}
        }"
    >

        <!-- Módulo principal -->
        <button
            type="button"
            title="Planificación Institucional"
            @click="
                sidebarCollapsed
                    ? (sidebarCollapsed = false, abierto = true)
                    : (abierto = !abierto)
            "
            :aria-expanded="abierto && !sidebarCollapsed"
            class="w-full {{ $planificacionActiva
                ? 'sidebar-link-active'
                : 'sidebar-link' }}"
            :class="sidebarCollapsed
                ? '!justify-center !gap-0 !px-0'
                : ''"
        >

            <!-- Ícono principal -->
            <i
                class="bi bi-diagram-3 flex-shrink-0"
                aria-hidden="true"
            ></i>

            <!-- Nombre del módulo -->
            <span
                x-show="!sidebarCollapsed"
                x-cloak
                class="flex-1 text-left whitespace-nowrap"
            >
                Planificación Institucional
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
             SUBMENÚS DE PLANIFICACIÓN INSTITUCIONAL
        ================================================== -->

        <div
            x-show="abierto && !sidebarCollapsed"
            x-cloak
            class="space-y-0.5 py-1"
        >

            @foreach ($submenusPlanificacion as $submenu)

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