<!-- =====================================================
     MÓDULO DE CONFIGURACIÓN
====================================================== -->

@if (
    puedeVer('usuarios')
    || puedeVer('roles')
    || puedeVer('entidades')
)

    @php
        $configuracionActivo = request()->routeIs(
            'roles.*',
            'entidades.*',
            'usuarios.*'
        );

        $submenusConfiguracion = [
            [
                'nombre' => 'Roles',
                'modulo' => 'roles',
                'ruta'   => 'roles.index',
                'patron' => 'roles.*',
            ],
            [
                'nombre' => 'Entidades',
                'modulo' => 'entidades',
                'ruta'   => 'entidades.index',
                'patron' => 'entidades.*',
            ],
            [
                'nombre' => 'Usuarios',
                'modulo' => 'usuarios',
                'ruta'   => 'usuarios.index',
                'patron' => 'usuarios.*',
            ],
        ];
    @endphp


    <div
        x-data="{
            abierto: {{ $configuracionActivo ? 'true' : 'false' }}
        }"
    >

        <!-- Módulo principal -->
        <button
            type="button"
            title="Configuración"
            @click="
                sidebarCollapsed
                    ? (sidebarCollapsed = false, abierto = true)
                    : (abierto = !abierto)
            "
            :aria-expanded="abierto && !sidebarCollapsed"
            class="w-full {{ $configuracionActivo
                ? 'sidebar-link-active'
                : 'sidebar-link' }}"
            :class="sidebarCollapsed
                ? '!justify-center !gap-0 !px-0'
                : ''"
        >

            <!-- Ícono principal -->
            <i
                class="bi bi-gear flex-shrink-0"
                aria-hidden="true"
            ></i>

            <!-- Nombre del módulo -->
            <span
                x-show="!sidebarCollapsed"
                x-cloak
                class="flex-1 text-left whitespace-nowrap"
            >
                Configuración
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
             SUBMENÚS DE CONFIGURACIÓN
        ================================================== -->

        <div
            x-show="abierto && !sidebarCollapsed"
            x-cloak
            class="space-y-0.5 py-1"
        >

            @foreach ($submenusConfiguracion as $submenu)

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