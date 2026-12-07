<x-layout :titulo="'Editar «'.$proyecto->nombre.'»'"
          :migas="[['texto' => 'Proyectos', 'url' => route('proyectos.index')], ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)], ['texto' => 'Editar']]">
    <x-tarjeta class="max-w-2xl">
        <form method="POST" action="{{ route('proyectos.update', $proyecto) }}" novalidate>
            @csrf
            @method('PUT')
            @include('proyectos._formulario')

            <div class="flex flex-wrap items-center gap-4">
                <x-boton tipo="submit">Guardar</x-boton>
                <x-boton variante="enlace" :href="route('proyectos.show', $proyecto)">Cancelar</x-boton>
            </div>
        </form>
    </x-tarjeta>
</x-layout>
