{{-- Seguimiento y control del proyecto (spec 007, CU-24 a CU-26) con la base visual (spec 017). --}}
<x-layout titulo="Seguimiento y control" :migas="[['texto' => 'Proyectos', 'url' => route('proyectos.index')], ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)], ['texto' => 'Seguimiento y control']]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="route('proyectos.ejecucion', $proyecto)">Ejecución</x-boton>
        <x-boton variante="secundario" :href="route('proyectos.show', $proyecto)">Ficha del proyecto</x-boton>
    </x-slot:acciones>

    @include('ejecucion._avisos')
    @include('seguimiento._valor-ganado')
    @include('seguimiento._cambios')
    @include('seguimiento._lineas-base')
    @include('seguimiento._riesgos')
</x-layout>
