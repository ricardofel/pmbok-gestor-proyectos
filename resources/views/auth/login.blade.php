{{--
    Pantalla de inicio de sesión (spec 017, CU-01). Solo la vista: la autenticación real
    (POST /login, validación, auditoría y redirección al CMI) es de la spec 002.
--}}
<x-layout titulo="Iniciar sesión" :sin-titulo="true">
    <div class="mx-auto max-w-md py-8">
        <x-tarjeta>
            <h1 class="mb-1 text-2xl font-semibold text-neutro-900">Iniciar sesión</h1>
            <p class="mb-6 text-sm text-neutro-600">Entra con tu correo y tu contraseña.</p>

            <form method="POST" action="{{ url('/login') }}">
                @csrf

                <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" requerido
                         autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" autofocus />

                <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="current-password" />

                <div class="mb-6 flex items-center gap-2">
                    <input type="checkbox" id="campo-remember" name="remember" value="1" @checked(old('remember'))
                           class="size-4 accent-marca-600">
                    <label for="campo-remember" class="text-sm text-neutro-800">Recordarme en este equipo</label>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <x-boton tipo="submit">Entrar</x-boton>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-sm text-marca-700 underline underline-offset-2 hover:text-marca-800">
                            ¿Olvidaste tu contraseña?
                        </a>
                    @endif
                </div>
            </form>
        </x-tarjeta>
    </div>
</x-layout>
