{{-- Ejecución del proyecto (spec 007, CU-19 a CU-23) con la base visual (spec 017). --}}
<x-layout titulo="Ejecución" :migas="[['texto' => 'Proyectos', 'url' => route('proyectos.index')], ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)], ['texto' => 'Ejecución']]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="route('proyectos.show', $proyecto)">Ficha del proyecto</x-boton>
    </x-slot:acciones>

    @include('ejecucion._avisos')
    @include('ejecucion._tablero')
</x-layout>
