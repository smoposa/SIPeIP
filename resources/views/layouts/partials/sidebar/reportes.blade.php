<!-- =====================================================
     MÓDULO DE REPORTES
====================================================== -->

@if (puedeVer('reportes'))

    <a
        href="{{ route('reportes.index') }}"
        title="Reportes"
        class="{{ request()->routeIs('reportes.*')
            ? 'sidebar-link-active'
            : 'sidebar-link' }}"
        :class="sidebarCollapsed
            ? '!justify-center !gap-0 !px-0'
            : ''"
        @if (request()->routeIs('reportes.*'))
            aria-current="page"
        @endif
    >

        <!-- Ícono principal -->
        <i
            class="bi bi-bar-chart-line flex-shrink-0"
            aria-hidden="true"
        ></i>

        <!-- Nombre del módulo -->
        <span
            x-show="!sidebarCollapsed"
            x-cloak
            class="whitespace-nowrap"
        >
            Reportes
        </span>

    </a>

@endif