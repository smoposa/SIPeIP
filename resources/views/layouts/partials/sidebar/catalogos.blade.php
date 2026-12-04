<!-- =====================================================
     MÓDULO DE CATÁLOGOS
====================================================== -->

@if (
    puedeVer('ods')
    || puedeVer('pnd')
    || puedeVer('clasificacion_inversion')
)

    @php
        $catalogosActivo = request()->routeIs(
            'ods.*',
            'pnd.*',
            'clasificacion-inversion.*'
        );

        $submenusCatalogos = [
            [
                'nombre'  => 'ODS',
                'modulo'  => 'ods',
                'ruta'    => 'ods.agendas.index',
                'patron'  => 'ods.*',
            ],
            [
                'nombre'  => 'PND',
                'modulo'  => 'pnd',
                'ruta'    => 'pnd.index',
                'patron'  => 'pnd.*',
            ],
            [
                'nombre'  => 'Clasificación de inversión',
                'modulo'  => 'clasificacion_inversion',
                'ruta'    => 'clasificacion-inversion.index',
                'patron'  => 'clasificacion-inversion.*',
            ],
        ];
    @endphp


    <div
        x-data="{
            abierto: {{ $catalogosActivo ? 'true' : 'false' }}
        }"
    >

        <!-- Módulo principal -->
        <button
            type="button"
            title="Catálogos"
            @click="
                sidebarCollapsed
                    ? (sidebarCollapsed = false, abierto = true)
                    : (abierto = !abierto)
            "
            :aria-expanded="abierto && !sidebarCollapsed"
            class="w-full {{ $catalogosActivo
                ? 'sidebar-link-active'
                : 'sidebar-link' }}"
            :class="sidebarCollapsed
                ? '!justify-center !gap-0 !px-0'
                : ''"
        >

            <!-- Ícono principal -->
            <i
                class="bi bi-journal-bookmark flex-shrink-0"
                aria-hidden="true"
            ></i>

            <!-- Nombre del módulo -->
            <span
                x-show="!sidebarCollapsed"
                x-cloak
                class="flex-1 text-left whitespace-nowrap"
            >
                Catálogos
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
             SUBMENÚS DE CATÁLOGOS
        ================================================== -->

        <div
            x-show="abierto && !sidebarCollapsed"
            x-cloak
            class="space-y-0.5 py-1"
        >

            @foreach ($submenusCatalogos as $submenu)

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