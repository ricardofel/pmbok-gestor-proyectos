<x-layout :titulo="'Editar a '.$usuario->nombre" :migas="[['texto' => 'Usuarios', 'url' => route('usuarios.index')], ['texto' => $usuario->nombre]]">
    <x-tarjeta class="max-w-2xl">
        <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
            @csrf
            @method('PUT')
            @include('usuarios._formulario')

            <div class="flex flex-wrap items-center gap-4">
                <x-boton tipo="submit">Guardar los cambios</x-boton>
                <x-boton variante="enlace" :href="route('usuarios.index')">Cancelar</x-boton>
            </div>
        </form>
    </x-tarjeta>
</x-layout>
