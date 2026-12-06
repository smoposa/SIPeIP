
<section>

    <!-- Encabezado -->
    <header>
        <h2 class="text-sm font-semibold text-gray-800">
            Cambiar contraseña
        </h2>

        <p class="mt-1 text-xs text-gray-500">
            Ingresa tu contraseña actual y establece una nueva contraseña segura.
        </p>
    </header>

    <!-- Formulario -->
    <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">

        @csrf
        @method('PUT')

        <!-- Contraseña actual -->
        <div>

            <x-input-label
                for="update_password_current_password"
                :value="'Contraseña actual'"
                class="!text-xs !font-medium !text-gray-700" />

            <x-text-input
                id="update_password_current_password"
                name="current_password"
                type="password"
                class="mt-1 block w-full !text-sm"
                autocomplete="current-password"
                required />

            <x-input-error
                :messages="$errors->updatePassword->get('current_password')"
                class="mt-2" />

        </div>

        <!-- Nueva contraseña -->
        <div>

            <x-input-label
                for="update_password_password"
                :value="'Nueva contraseña'"
                class="!text-xs !font-medium !text-gray-700" />

            <x-text-input
                id="update_password_password"
                name="password"
                type="password"
                class="mt-1 block w-full !text-sm"
                autocomplete="new-password"
                required />

            <x-input-error
                :messages="$errors->updatePassword->get('password')"
                class="mt-2" />

        </div>

        <!-- Confirmar contraseña -->
        <div>

            <x-input-label
                for="update_password_password_confirmation"
                :value="'Confirmar nueva contraseña'"
                class="!text-xs !font-medium !text-gray-700" />

            <x-text-input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                class="mt-1 block w-full !text-sm"
                autocomplete="new-password"
                required />

            <x-input-error
                :messages="$errors->updatePassword->get('password_confirmation')"
                class="mt-2" />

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
