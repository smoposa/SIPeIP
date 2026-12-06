
<x-guest-layout>

    <div class="bg-white rounded-xl shadow-md p-6">

        <!-- Ícono de recuperación -->
        <div class="flex items-center justify-center w-11 h-11
                    rounded-lg bg-blue-50 text-[#024687] mb-4">

            <i class="bi bi-lock text-xl"></i>

        </div>

        <!-- Título -->
        <h2 class="text-xl font-bold text-gray-800 mb-2">
            Recuperar contraseña
        </h2>

        <!-- Descripción -->
        <p class="text-sm text-gray-500 mb-6">
            Te enviaremos un enlace para crear una nueva contraseña.
        </p>

        <!-- Estado de la sesión -->
        <x-auth-session-status
            class="mb-4"
            :status="session('status')" />

        <!-- Formulario de recuperación -->
        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <!-- Correo -->
            <div>

                <x-input-label
                    for="email"
                    :value="'Email'"
                    class="!text-xs !font-medium !text-gray-700" />

                <x-text-input
                    id="email"
                    class="block mt-1 w-full"
                    type="email"
                    name="email"
                    :value="old('email')"
                    placeholder="tu@correo.com"
                    required
                    autofocus
                    autocomplete="email" />

                <x-input-error
                    :messages="$errors->get('email')"
                    class="mt-2" />

            </div>

            <!-- Botón de envío -->
            <div class="mt-6">

                <x-primary-button class="w-full justify-center">
                    Enviar enlace
                </x-primary-button>

            </div>

        </form>

        <!-- Volver al inicio de sesión -->
        <div class="mt-6">

            <a
                href="{{ route('login') }}"
                class="inline-flex items-center gap-2 text-xs
                       font-medium text-[#024687] hover:underline">

                <i class="bi bi-arrow-left text-sm"></i>

                Volver a iniciar sesión

            </a>

        </div>

    </div>

</x-guest-layout>
