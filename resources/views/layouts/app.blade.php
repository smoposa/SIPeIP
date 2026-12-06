<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    @php
    $modulosTitulo = [
        'roles' => 'Roles',
        'usuarios' => 'Usuarios',
        'entidades' => 'Entidades',
        'planes' => 'Planes',
        'objetivos' => 'Objetivos',
        'metas' => 'Metas',
        'indicadores' => 'Indicadores',
        'programas' => 'Programas',
        'proyectos' => 'Proyectos',
        'avances' => 'Avances físicos',
        'presupuestos' => 'Presupuestos',
        'ods' => 'ODS',
        'pnd' => 'PND',
        'clasificacion_inversion' => 'Clasificación de inversión',
        'reportes' => 'Reportes',
        'auditoria' => 'Auditoría',
    ];

    $nombreRuta = request()->route()?->getName() ?? '';

    $moduloActual = explode('.', $nombreRuta)[0];

    $tituloModulo = $modulosTitulo[$moduloActual] ?? 'Inicio';
@endphp

<title>SIPeIP | {{ $tituloModulo }}</title>

    <!-- Favicon -->
    @include('layouts.partials.favicon')


    <!-- Fuentes -->
    <link
        rel="preconnect"
        href="https://fonts.bunny.net"
    >

    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"
        rel="stylesheet"
    >


    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- Evitar parpadeo de Alpine -->
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>


    <!-- CSS y JavaScript -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>


<body class="h-screen overflow-hidden font-sans antialiased">

    <div
        x-data="{
            sidebarCollapsed:
                localStorage.getItem('sipeip-sidebar-collapsed') === 'true',

            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;

                localStorage.setItem(
                    'sipeip-sidebar-collapsed',
                    this.sidebarCollapsed
                );
            }
        }"
        class="flex h-screen w-full overflow-hidden bg-white"
    >


        <!-- =================================================
             CONTENEDOR DEL SIDEBAR
        ================================================== -->

        <div
            :class="sidebarCollapsed
                ? 'sidebar-collapsed w-[72px]'
                : 'w-72'"
            class="relative z-30 flex-shrink-0
                   transition-all duration-300 ease-in-out"
        >


            <!-- =============================================
                 SIDEBAR
            ============================================== -->

            <aside
                class="h-full w-full overflow-hidden
                       border-r border-gray-200 bg-[#f3f2f1]
                       shadow-sm"
            >

                @include('layouts.sidebar')

            </aside>


            <!-- =============================================
                 BOTÓN EXTERNO PARA CONTRAER O EXPANDIR
            ============================================== -->

            <button
                type="button"
                @click="toggleSidebar()"
                :title="sidebarCollapsed
                    ? 'Expandir menú'
                    : 'Contraer menú'"
                :aria-label="sidebarCollapsed
                    ? 'Expandir menú lateral'
                    : 'Contraer menú lateral'"
                class="absolute right-0 bottom-5 z-50
                       flex h-8 w-8 translate-x-1/2
                       items-center justify-center
                       rounded-full
                       border border-gray-200
                       bg-white text-[#024687]
                       shadow-md
                       transition-colors duration-200
                       hover:border-[#024687]
                       hover:bg-[#eef4f8]
                       focus:outline-none
                       focus:ring-2
                       focus:ring-[#024687]/30"
            >

                <i
                    class="bi text-sm"
                    :class="sidebarCollapsed
                        ? 'bi-chevron-right'
                        : 'bi-chevron-left'"
                ></i>

            </button>

        </div>


        <!-- =================================================
             CONTENIDO PRINCIPAL
        ================================================== -->

        <div class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">

            <!-- Barra superior -->
            @include('layouts.navigation')


            <!-- Encabezado de la página -->
            @isset($header)

                <header class="border-b border-gray-200 bg-white">

                    <div class="px-6 py-3">
                        {{ $header }}
                    </div>

                </header>

            @endisset


            <!-- Contenido de la página -->
            <main
                class="min-h-0 min-w-0 max-w-full flex-1 overflow-y-auto overflow-x-hidden">

                {{ $slot }}

            </main>

        </div>

    </div>

    @stack('scripts')

</body>

</html>