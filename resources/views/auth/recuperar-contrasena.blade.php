{{-- Recuperar la contraseña (spec 002, CU-02) con la base visual (spec 017). --}}
<x-tarjeta-acceso titulo="Recuperar la contraseña">
    <p class="mb-4 text-neutro-700">Escribe el correo de tu cuenta y te enviaremos un enlace para elegir una contraseña nueva.</p>

    <form method="POST" action="{{ route('contrasena.enviar') }}" novalidate>
        @csrf

        <x-campo nombre="correo" etiqueta="Correo" tipo="email" requerido autocomplete="username"
                 autocapitalize="none" autocorrect="off" spellcheck="false" autofocus />

        <div class="flex flex-wrap items-center gap-4">
            <x-boton tipo="submit">Enviar el enlace</x-boton>
            <x-boton variante="enlace" :href="route('sesion.crear')">Volver a iniciar sesión</x-boton>
        </div>
    </form>
</x-tarjeta-acceso>
