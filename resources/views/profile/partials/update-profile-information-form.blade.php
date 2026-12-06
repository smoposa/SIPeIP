
<section>

    <!-- Encabezado -->
    <header>
        <h2 class="text-sm font-semibold text-gray-800">
            Editar información personal
        </h2>

        <p class="mt-1 text-xs text-gray-500">
            Actualiza tu nombre y correo electrónico registrado en el sistema.
        </p>
    </header>

    <!-- Formulario de verificación -->
    <form id="send-verification" method="POST" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <!-- Formulario de información personal -->
    <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">

        @csrf
        @method('PATCH')

        <!-- Nombre -->
        <div>

            <x-input-label
                for="name"
                :value="'Nombre completo'"
                class="!text-xs !font-medium !text-gray-700" />

            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1 block w-full !text-sm"
                :value="old('name', $user->name)"
                required
                autocomplete="name" />

            <x-input-error
                :messages="$errors->get('name')"
                class="mt-2" />

        </div>

        <!-- Correo electrónico -->
        <div>

            <x-input-label
                for="email"
                :value="'Correo electrónico'"
                class="!text-xs !font-medium !text-gray-700" />

            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1 block w-full !text-sm"
                :value="old('email', $user->email)"
                required
                autocomplete="username" />

            <x-input-error
                :messages="$errors->get('email')"
                class="mt-2" />

            <!-- Verificación del correo electrónico -->
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())

                <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 p-3">

                    <div class="flex items-start gap-2">

                        <i class="bi bi-exclamation-circle text-amber-600"></i>

                        <div>

                            <p class="text-xs text-amber-800">
                                Tu correo electrónico aún no ha sido verificado.
                            </p>

                            <button
                                type="submit"
                                form="send-verification"
                                class="mt-2 text-xs font-medium text-[#024687]
                                       hover:underline">

                                Reenviar correo de verificación

                            </button>

                        </div>

                    </div>

                    @if (session('status') === 'verification-link-sent')

                        <p class="mt-3 text-xs font-medium text-green-700">
                            Se ha enviado un nuevo enlace de verificación
                            a tu correo electrónico.
                        </p>

                    @endif

                </div>

            @endif

        </div>

        <!-- Botón guardar -->
        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4">

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-2
                       rounded-md bg-[#024687] px-4 py-2.5
                       text-xs font-medium text-white
                       transition-colors duration-200
                       hover:bg-[#023666]
                       focus:outline-none focus:ring-2
                       focus:ring-[#024687] focus:ring-offset-2">

                <i class="bi bi-check-lg" aria-hidden="true"></i>

                Guardar cambios

            </button>

        </div>

    </form>

</section>
