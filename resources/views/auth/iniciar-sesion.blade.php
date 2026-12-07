{{-- Inicio de sesión (spec 002, CU-01) con la base visual (spec 017). --}}
<x-tarjeta-acceso titulo="Iniciar sesión">
    <form method="POST" action="{{ route('sesion.guardar') }}" novalidate>
        @csrf

        <x-campo nombre="correo" etiqueta="Correo" tipo="email" requerido autocomplete="username"
                 autocapitalize="none" autocorrect="off" spellcheck="false" autofocus />
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="current-password" />

        <div class="flex flex-wrap items-center gap-4">
            <x-boton tipo="submit">Entrar</x-boton>
            <x-boton variante="enlace" :href="route('contrasena.solicitar')">¿Olvidaste tu contraseña?</x-boton>
        </div>
    </form>
</x-tarjeta-acceso>
