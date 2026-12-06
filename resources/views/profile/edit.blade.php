
<x-app-layout>

    @php
        $nombreCompleto = trim(
            ($user->nombres ?? '') . ' ' .
            ($user->apellidos ?? '')
        ) ?: $user->name;

        $iniciales = mb_strtoupper(
            mb_substr(trim($user->nombres ?? '') ?: $user->name, 0, 1) .
            mb_substr(trim($user->apellidos ?? ''), 0, 1)
        );

        $nombreRol = $user->rol?->nombre ?? 'Sin rol asignado';
        $nombreEntidad = $user->entidad?->nombre ?? 'Sin entidad asignada';
    @endphp

    <div
        class="p-4 sm:p-6 space-y-5"
        x-data="{
            editarPerfil: @js($errors->has('name') || $errors->has('email')),
            gestionarPassword: @js($errors->updatePassword->any())
        }"
    >

        <!-- Encabezado -->
        <div>
            <h1 class="text-xl font-semibold text-gray-800">
                Mi perfil
            </h1>

            <p class="mt-1 text-xs text-gray-500">
                Consulta y administra la información de tu cuenta.
            </p>
        </div>


        <!-- Resumen del perfil -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">

            <!-- Portada -->
            <div class="h-28 bg-gradient-to-r from-[#024687] to-[#3279ae]">
            </div>

            <!-- Información del usuario -->
            <div class="px-5 pb-5">

                <!-- Avatar -->
                <div class="-mt-10 flex h-20 w-20 items-center justify-center
                            rounded-full border-4 border-white bg-[#024687]
                            text-2xl font-semibold text-white shadow-sm">

                    {{ $iniciales }}

                </div>

                <!-- Nombre y rol -->
                <div class="mt-3">

                    <h2 class="text-xl font-semibold text-gray-800">
                        {{ $nombreCompleto }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        {{ $nombreRol }}
                    </p>

                </div>

                <!-- Datos institucionales -->
                <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2
                            text-xs text-gray-500">

                    <span class="flex items-center gap-2">
                        <i class="bi bi-building text-[#024687]"></i>
                        {{ $nombreEntidad }}
                    </span>

                    <span class="flex items-center gap-2">
                        <i class="bi bi-envelope text-[#024687]"></i>
                        {{ $user->email }}
                    </span>

                </div>

                @if ($user->created_at)

                    <p class="mt-3 text-xs text-gray-500">

                        Usuario registrado desde

                        <span class="font-medium text-gray-700">
                            {{ $user->created_at->locale('es')->translatedFormat('F \d\e Y') }}
                        </span>

                    </p>

                @endif

                <!-- Resumen de la cuenta -->
                <div class="mt-5 grid grid-cols-1 divide-y divide-gray-200
                            rounded-md bg-gray-50 sm:grid-cols-3
                            sm:divide-x sm:divide-y-0">

                    <div class="px-4 py-3 text-center">

                        <p class="text-xs text-gray-500">
                            Estado de la cuenta
                        </p>

                        <p class="mt-1 text-sm font-semibold text-gray-800">
                            {{ $user->estado ?? 'No definido' }}
                        </p>

                    </div>

                    <div class="px-4 py-3 text-center">

                        <p class="text-xs text-gray-500">
                            Rol asignado
                        </p>

                        <p class="mt-1 text-sm font-semibold text-gray-800">
                            {{ $nombreRol }}
                        </p>

                    </div>

                    <div class="px-4 py-3 text-center">

                        <p class="text-xs text-gray-500">
                            Cargo
                        </p>

                        <p class="mt-1 text-sm font-semibold text-gray-800">
                            {{ $user->cargo ?: 'Sin cargo registrado' }}
                        </p>

                    </div>

                </div>

            </div>

        </div>


        <!-- Información personal -->
        <div class="rounded-lg border border-gray-200 bg-white p-5">

            <!-- Encabezado de la tarjeta -->
            <div class="flex items-start justify-between gap-4">

                <div>

                    <h3 class="text-sm font-semibold text-gray-800">
                        Información personal
                    </h3>

                    <p class="mt-1 text-xs text-gray-500">
                        Datos personales y de contacto del usuario.
                    </p>

                </div>

                <button
                    type="button"
                    @click="editarPerfil = !editarPerfil"
                    :aria-expanded="editarPerfil"
                    class="inline-flex items-center gap-2 rounded-md
                           border border-gray-200 px-3 py-2 text-xs
                           font-medium text-[#024687]
                           transition-colors hover:bg-blue-50">

                    <i class="bi bi-pencil"></i>

                    <span x-text="editarPerfil ? 'Cancelar' : 'Editar'">
                    </span>

                </button>

            </div>

            @if (session('status') === 'profile-updated')

                <div class="mt-4 rounded-md bg-green-50 p-3 text-xs text-green-700">
                    La información del perfil se actualizó correctamente.
                </div>

            @endif

            <!-- Datos personales -->
            <div x-show="!editarPerfil" class="mt-5">

                <div class="flex items-center gap-3 pb-4">

                    <div class="flex h-11 w-11 items-center justify-center
                                rounded-full bg-[#024687]
                                text-sm font-semibold text-white">

                        {{ $iniciales }}

                    </div>

                    <div>

                        <p class="text-sm font-semibold text-gray-800">
                            {{ $nombreCompleto }}
                        </p>

                        <p class="mt-1 text-xs text-gray-500">
                            {{ $nombreRol }}
                        </p>

                    </div>

                </div>

                <p class="mb-2 text-xs font-semibold uppercase
                          tracking-wide text-gray-500">
                    Datos del usuario
                </p>

                @php
                    $datosPerfil = [
                        'Identificación' => $user->identificacion,
                        'Nombres' => $user->nombres,
                        'Apellidos' => $user->apellidos,
                        'Correo electrónico' => $user->email,
                        'Cargo' => $user->cargo,
                        'Entidad' => $nombreEntidad,
                        'Rol' => $nombreRol,
                    ];
                @endphp

                <div class="divide-y divide-gray-100 border-t border-gray-100">

                    @foreach ($datosPerfil as $etiqueta => $valor)

                        <div class="flex flex-col gap-1 py-3
                                    sm:flex-row sm:items-center
                                    sm:justify-between sm:gap-4">

                            <span class="text-xs text-gray-500">
                                {{ $etiqueta }}
                            </span>

                            <span class="break-all text-xs font-medium
                                         text-gray-800 sm:text-right">
                                {{ $valor ?: 'No registrado' }}
                            </span>

                        </div>

                    @endforeach

                </div>

            </div>

            <!-- Formulario de edición -->
            <div
                x-show="editarPerfil"
                x-cloak
                x-transition
                class="mt-5 border-t border-gray-100 pt-5">

                <div class="max-w-xl">

                    @include('profile.partials.update-profile-information-form')

                </div>

            </div>

        </div>


        <!-- Seguridad -->
        <div class="rounded-lg border border-gray-200 bg-white p-5">

            <div class="flex items-center justify-between gap-4">

                <div class="flex items-center gap-3">

                    <div class="flex h-10 w-10 shrink-0 items-center
                                justify-center rounded-lg bg-blue-50
                                text-lg text-[#024687]">

                        <i class="bi bi-shield-lock"></i>

                    </div>

                    <div>

                        <h3 class="text-sm font-semibold text-gray-800">
                            Seguridad
                        </h3>

                        <p class="mt-1 text-xs text-gray-500">
                            Administra tu contraseña de acceso al sistema.
                        </p>

                    </div>

                </div>

                <button
                    type="button"
                    @click="gestionarPassword = !gestionarPassword"
                    :aria-expanded="gestionarPassword"
                    class="inline-flex items-center gap-2 rounded-md
                           border border-gray-200 px-3 py-2 text-xs
                           font-medium text-[#024687]
                           transition-colors hover:bg-blue-50">

                    <span x-text="gestionarPassword ? 'Cancelar' : 'Gestionar'">
                    </span>

                </button>

            </div>

            @if (session('status') === 'password-updated')

                <div class="mt-4 rounded-md bg-green-50 p-3 text-xs text-green-700">
                    La contraseña se actualizó correctamente.
                </div>

            @endif

            <!-- Formulario de cambio de contraseña -->
            <div
                x-show="gestionarPassword"
                x-cloak
                x-transition
                class="mt-5 border-t border-gray-100 pt-5">

                <div class="max-w-xl">

                    @include('profile.partials.update-password-form')

                </div>

            </div>

        </div>

    </div>

</x-app-layout>
