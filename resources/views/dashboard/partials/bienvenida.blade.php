@php
    $fechaActual = now('America/Guayaquil')->locale('es');

    $horaActual = $fechaActual->hour;

    $saludo = match (true) {
        $horaActual >= 5 && $horaActual < 12 => 'Buenos días',
        $horaActual >= 12 && $horaActual < 19 => 'Buenas tardes',
        default => 'Buenas noches',
    };

    $primerNombre = \Illuminate\Support\Str::before(
        trim($usuario->nombres ?? '') ?: $usuario->name,
        ' '
    );
@endphp


<!-- =====================================================
     BIENVENIDA AL USUARIO
====================================================== -->

<section aria-labelledby="titulo-bienvenida">

    <div class="flex flex-wrap items-center justify-between gap-3">

        <div>

            <!-- Fecha actual -->
            <p class="text-xs font-medium text-gray-500">
                {{ ucfirst($fechaActual->translatedFormat('l, j \d\e F \d\e Y')) }}
            </p>


            <!-- Saludo personalizado -->
            <h1
                id="titulo-bienvenida"
                class="mt-1 text-2xl font-semibold text-gray-800"
            >
                {{ $saludo }}, {{ $primerNombre }}
            </h1>


            <!-- Entidad institucional -->
            <div class="mt-2 flex items-center gap-2 text-sm text-gray-500">

                <i
                    class="bi bi-building text-[#024687]"
                    aria-hidden="true"
                ></i>

                <span>
                    {{ $usuario->entidad?->nombre ?? 'Sistema Integral de Planificación e Inversión Pública' }}
                </span>

            </div>

        </div>

    </div>


    <!-- =================================================
         AVISO DE ENTIDAD NO ASIGNADA
    ================================================== -->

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
