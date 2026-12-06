
<div class="flex h-screen flex-col bg-[#f3f2f1]">

    <!-- =====================================================
         PERMISOS DE LAS SECCIONES
    ====================================================== -->

    @php
        $mostrarGestionInstitucional =
            puedeVer('planes')
            || puedeVer('objetivos')
            || puedeVer('metas')
            || puedeVer('indicadores')
            || puedeVer('programas')
            || puedeVer('proyectos')
            || puedeVer('avances')
            || puedeVer('presupuestos')
            || puedeVer('reportes');

        $mostrarAdministracion =
            puedeVer('ods')
            || puedeVer('pnd')
            || puedeVer('clasificacion_inversion')
            || puedeVer('usuarios')
            || puedeVer('roles')
            || puedeVer('entidades')
            || puedeVer('auditoria');
    @endphp


    <!-- =====================================================
         LOGOTIPO
    ====================================================== -->

    <div class="h-[72px] flex-shrink-0 border-b border-gray-200">

        <!-- Logo completo -->
        <a
            x-show="!sidebarCollapsed"
            x-cloak
            href="{{ route('dashboard') }}"
            class="flex h-full flex-col items-center justify-center px-8"
            title="SIPeIP - Ir al inicio"
        >

            <img
                src="{{ asset('images/menusidebar.png') }}"
                alt="Sistema Integral de Planificación e Inversión Pública"
                class="h-11 w-auto object-contain"
            >

            <div class="mt-0.5 whitespace-nowrap text-xs text-gray-500">
                Planificación e Inversión Pública
            </div>

        </a>


        <!-- Logo compacto -->
        <a
            x-show="sidebarCollapsed"
            x-cloak
            href="{{ route('dashboard') }}"
            class="flex h-full items-center justify-center"
            title="SIPeIP - Ir al inicio"
        >

            <img
                src="{{ asset('images/logo-sipeip-compacto.png') }}"
                alt="SIPeIP"
                class="h-9 w-9 object-contain"
            >

        </a>

    </div>


    <!-- =====================================================
         MENÚ PRINCIPAL
    ====================================================== -->

    <nav class="min-h-0 flex-1 overflow-y-auto overflow-x-hidden py-3">

        <!-- Inicio -->
        <a
            href="{{ route('dashboard') }}"
            title="Inicio"
            class="{{ request()->routeIs('dashboard')
                ? 'sidebar-link-active'
                : 'sidebar-link' }}"
            :class="sidebarCollapsed
                ? '!justify-center !gap-0 !px-0'
                : ''"
        >

            <i class="bi bi-house-door flex-shrink-0"></i>

            <span
                x-show="!sidebarCollapsed"
                x-cloak
                class="whitespace-nowrap"
            >
                Inicio
            </span>

        </a>


        <!-- =================================================
             GESTIÓN INSTITUCIONAL
        ================================================== -->

        @if ($mostrarGestionInstitucional)

            <div class="mt-3">

                <div
                    x-show="!sidebarCollapsed"
                    x-cloak
                    class="sidebar-section-title"
                >
                    Gestión institucional
                </div>

                @include('layouts.partials.sidebar.planificacion')

                @include('layouts.partials.sidebar.inversion')

                @include('layouts.partials.sidebar.seguimiento')

                @include('layouts.partials.sidebar.reportes')

            </div>

        @endif


        <!-- =================================================
             ADMINISTRACIÓN
        ================================================== -->

        @if ($mostrarAdministracion)

            <div class="mt-3">

                <!-- Separador de secciones -->
                @if ($mostrarGestionInstitucional)

                    <div class="sidebar-section-divider"></div>

                @endif


                <div
                    x-show="!sidebarCollapsed"
                    x-cloak
                    class="sidebar-section-title"
                >
                    Administración
                </div>

                @include('layouts.partials.sidebar.configuracion')
                
                @include('layouts.partials.sidebar.catalogos')

                @include('layouts.partials.sidebar.auditoria')

            </div>

        @endif

    </nav>


    <!-- =====================================================
         CERRAR SESIÓN
    ====================================================== -->

    <div
        class="flex-shrink-0 border-t border-gray-200"
        :class="sidebarCollapsed ? 'p-2' : 'p-3'"
    >

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                title="Cerrar sesión"
                aria-label="Cerrar sesión"
                class="group flex w-full items-center
                       rounded-lg px-3 py-3
                       text-sm font-medium text-[#c43d3d]
                       transition-colors duration-200
                       hover:bg-[#fbe8e8]
                       focus-visible:outline-none
                       focus-visible:ring-2
                       focus-visible:ring-[#024687]"
                :class="sidebarCollapsed
                    ? 'justify-center gap-0'
                    : 'justify-start gap-3'"
            >

                <i
                    class="bi bi-box-arrow-right
                           flex-shrink-0 text-lg
                           transition-colors duration-200
                           group-hover:text-[#024687]"
                ></i>

                <span
                    x-show="!sidebarCollapsed"
                    x-cloak
                    class="whitespace-nowrap"
                >
                    Cerrar sesión
                </span>

            </button>

        </form>

    </div>

</div>
