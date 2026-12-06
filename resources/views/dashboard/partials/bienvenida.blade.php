<!-- =====================================================
     BIENVENIDA AL USUARIO
====================================================== -->

<section aria-labelledby="titulo-bienvenida">

    <div class="flex flex-wrap items-center justify-between gap-3">

        <div>

            <p class="text-xs font-medium text-gray-500">
                {{ now()->locale('es')->translatedFormat('l, j \d\e F \d\e Y') }}
            </p>

            <h1
                id="titulo-bienvenida"
                class="mt-1 text-2xl font-semibold text-gray-800"
            >
                Bienvenido al sistema, {{ $usuario->nombres ?: $usuario->name }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $usuario->entidad?->nombre ?? 'Sistema Integral de Planificación e Inversión Pública' }}
            </p>

        </div>

    </div>


    <!-- Aviso de entidad no asignada -->
    @if (!$usuario->entidad_id)

        <div
            class="mt-4 flex items-start gap-3 rounded-lg
                   border border-amber-200 bg-amber-50
                   p-3 text-sm text-amber-800"
        >

            <i class="bi bi-info-circle flex-shrink-0"></i>

            <p>
                Tu usuario no tiene una entidad asignada.
                Los indicadores institucionales estarán disponibles
                cuando se asigne una.
            </p>

        </div>

    @endif

</section>
