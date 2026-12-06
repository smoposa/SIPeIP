
<x-guest-layout>

    <!-- Estado de la sesión -->
    <x-auth-session-status
        class="mb-4"
        :status="session('status')" />

    <!-- Formulario de inicio de sesión -->
    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="bg-white rounded-xl shadow-lg p-6">

            <!-- Título -->
            <h2 class="text-xl font-bold text-gray-800 text-center mb-6">
                Acceso al sistema
            </h2>

            <!-- Correo -->
            <div>

                <x-input-label
                    for="email"
                    :value="'Email'"
                    class="!text-xs !font-medium !text-gray-600" />

                <x-text-input
                    id="email"
                    class="block mt-1 w-full"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="username" />

                <x-input-error
                    :messages="$errors->get('email')"
                    class="mt-2" />

            </div>

            <!-- Contraseña -->
            <div class="mt-4">

                <div class="flex items-center justify-between">

                    <x-input-label
                        for="password"
                        :value="'Contraseña'"
                        class="!text-xs !font-medium !text-gray-600" />

                    <a
                        href="{{ route('password.request') }}"
                        class="text-xs font-normal text-[#024687] hover:underline">
                        ¿Olvidaste tu contraseña?
                    </a>

                </div>

                <div class="relative mt-1">

                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="block w-full rounded-md border-gray-300
                               bg-white text-gray-900 text-sm px-3 py-2
                               pr-10 shadow-sm focus:border-blue-600
                               focus:ring-blue-600">

                    <button
                        type="button"
                        onclick="togglePassword()"
                        aria-label="Mostrar contraseña"
                        class="absolute inset-y-0 right-0 flex items-center
                               px-3 text-gray-500 hover:text-blue-600">

                        <i id="eyeIcon" class="bi bi-eye-slash"></i>

                    </button>

                </div>

                <x-input-error
                    :messages="$errors->get('password')"
                    class="mt-2" />

            </div>

            <!-- Botón de acceso -->
            <div class="mt-8">

                <x-primary-button class="w-full justify-center">
                    Ingresar
                </x-primary-button>

            </div>

        </div>

    </form>

    <!-- Mostrar u ocultar contraseña -->
    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const button = eyeIcon.closest('button');

            if (password.type === 'password') {
                password.type = 'text';

                eyeIcon.classList.remove('bi-eye-slash');
                eyeIcon.classList.add('bi-eye');

                button.setAttribute('aria-label', 'Ocultar contraseña');
            } else {
                password.type = 'password';

                eyeIcon.classList.remove('bi-eye');
                eyeIcon.classList.add('bi-eye-slash');

                button.setAttribute('aria-label', 'Mostrar contraseña');
            }
        }
    </script>

</x-guest-layout>
