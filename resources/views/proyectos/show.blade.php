{{-- Ficha del proyecto (spec 003) con la base visual (spec 017). --}}
<x-layout :titulo="$proyecto->nombre" :migas="[['texto' => 'Proyectos', 'url' => route('proyectos.index')], ['texto' => $proyecto->nombre]]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="route('proyectos.inicio.show', $proyecto)">Inicio</x-boton>
        <x-boton variante="secundario" :href="route('proyectos.planificacion.show', $proyecto)">Planificación</x-boton>
        <x-boton variante="secundario" :href="route('proyectos.ejecucion', $proyecto)">Ejecución</x-boton>
        <x-boton variante="secundario" :href="route('proyectos.seguimiento', $proyecto)">Seguimiento y control</x-boton>
        <x-boton variante="secundario" :href="route('proyectos.cierre.show', $proyecto)">Cierre</x-boton>
        @can('verCmi', $proyecto)
            <x-boton variante="secundario" :href="route('proyectos.cmi', $proyecto)">Cuadro de mando</x-boton>
        @endcan
        @can('administrar', $proyecto)
            <x-boton variante="secundario" :href="route('proyectos.edit', $proyecto)">Editar nombre y gerente</x-boton>
        @endcan
    </x-slot:acciones>

    <x-tarjeta class="mb-6">
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
            <dt class="font-semibold">Gerente de proyecto</dt>
            <dd>{{ $gerente?->nombre ?? 'Sin asignar' }}</dd>

            <dt class="font-semibold">Fase actual</dt>
            <dd>
                {{ $proyecto->fase_actual->etiqueta() }}
                @if ($proyecto->faseEnCurso()['fecha_inicio'])
                    (desde el {{ \App\Models\Proyecto::fechaLegible($proyecto->faseEnCurso()['fecha_inicio']) }})
                @endif
            </dd>

            <dt class="font-semibold">Estado</dt>
            <dd><x-estado-proyecto :estado="$proyecto->estado" /></dd>
        </dl>
    </x-tarjeta>

    @include('proyectos._fases')
    @include('proyectos._equipo')
</x-layout>
