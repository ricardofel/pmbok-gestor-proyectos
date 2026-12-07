<x-layout titulo="Dar de alta a un usuario" :migas="[['texto' => 'Usuarios', 'url' => route('usuarios.index')], ['texto' => 'Dar de alta']]">
    <x-tarjeta class="max-w-2xl">
        <p class="mb-4 text-neutro-700">Le enviaremos un enlace por correo para que elija su contraseña.</p>

        <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
            @csrf
            @include('usuarios._formulario', ['usuario' => null, 'puedeCambiarRol' => true])

            <div class="flex flex-wrap items-center gap-4">
                <x-boton tipo="submit">Dar de alta</x-boton>
                <x-boton variante="enlace" :href="route('usuarios.index')">Cancelar</x-boton>
            </div>
        </form>
    </x-tarjeta>
</x-layout>
