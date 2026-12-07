<x-layout titulo="Registrar proyecto" :migas="[['texto' => 'Proyectos', 'url' => route('proyectos.index')], ['texto' => 'Registrar proyecto']]">
    <x-tarjeta class="max-w-2xl">
        <p class="mb-4 text-neutro-700">El proyecto empieza en la fase Inicio con los entregables obligatorios configurados para esa fase.</p>

        <form method="POST" action="{{ route('proyectos.store') }}" novalidate>
            @csrf
            @include('proyectos._formulario', ['proyecto' => null])

            <div class="flex flex-wrap items-center gap-4">
                <x-boton tipo="submit">Registrar</x-boton>
                <x-boton variante="enlace" :href="route('proyectos.index')">Cancelar</x-boton>
            </div>
        </form>
    </x-tarjeta>
</x-layout>
