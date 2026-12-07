{{-- Elegir una contraseña nueva (spec 002, CU-02) con la base visual (spec 017). --}}
<x-tarjeta-acceso titulo="Elegir la contraseña">
    <form method="POST" action="{{ route('contrasena.actualizar') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-campo nombre="correo" etiqueta="Correo" tipo="email" :valor="$correo" requerido autocomplete="username"
                 autocapitalize="none" autocorrect="off" spellcheck="false" />
        <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" requerido autocomplete="new-password"
                 ayuda="Al menos 8 caracteres." autofocus />
        <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" requerido autocomplete="new-password" />

        <x-boton tipo="submit">Guardar la contraseña</x-boton>
    </form>
</x-tarjeta-acceso>
