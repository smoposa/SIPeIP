<!-- =====================================================
     MÓDULO DE AUDITORÍA
====================================================== -->

@if (puedeVer('auditoria'))

    <div
        x-data="{
            abierto: {{ request()->routeIs('auditoria.*') ? 'true' : 'false' }}
        }"
    >

        <!-- Módulo principal -->
        <button
            type="button"
            title="Auditoría"
            @click="
                sidebarCollapsed
                    ? (sidebarCollapsed = false, abierto = true)
                    : (abierto = !abierto)
            "
            :aria-expanded="abierto && !sidebarCollapsed"
            class="w-full {{ request()->routeIs('auditoria.*')
                ? 'sidebar-link-active'
                : 'sidebar-link' }}"
            :class="sidebarCollapsed
                ? '!justify-center !gap-0 !px-0'
                : ''"
        >

            <!-- Ícono principal -->
            <i
                class="bi bi-shield-check flex-shrink-0"
                aria-hidden="true"
            ></i>

            <!-- Nombre del módulo -->
            <span
                x-show="!sidebarCollapsed"
                x-cloak
                class="flex-1 text-left whitespace-nowrap"
            >
                Auditoría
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
             SUBMENÚS DE AUDITORÍA
        ================================================== -->

        <div
            x-show="abierto && !sidebarCollapsed"
            x-cloak
            class="space-y-0.5 py-1"
        >

            @php
                $submenusAuditoria = [
                    'resumen'   => 'Resumen',
                    'index'     => 'Bitácora general',
                    'seguridad' => 'Accesos y seguridad',
                    'historial' => 'Historial de cambios',
                ];
            @endphp

            @foreach ($submenusAuditoria as $ruta => $nombre)

                <a
                    href="{{ route('auditoria.' . $ruta) }}"
                    @if (request()->routeIs('auditoria.' . $ruta))
                        aria-current="page"
                    @endif
                    class="block py-2 pl-9 pr-3 text-xs
                        {{ request()->routeIs('auditoria.' . $ruta)
                            ? 'bg-blue-100 font-semibold text-[#024687]'
                            : 'text-gray-700 hover:bg-gray-200' }}"
                >

                    {{ $nombre }}

                </a>

            @endforeach

        </div>

    </div>

@endif