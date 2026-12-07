{{-- Portafolio de proyectos (spec 003, CU-09) con la base visual (spec 017). --}}
<x-layout titulo="Proyectos">
    @can('create', \App\Models\Proyecto::class)
        <x-slot:acciones>
            <x-boton :href="route('proyectos.create')">Registrar proyecto</x-boton>
        </x-slot:acciones>
    @endcan

    <search>
        <form method="GET" action="{{ route('proyectos.index') }}" novalidate
              class="mb-6 grid gap-x-4 rounded-tarjeta border border-neutro-200 bg-blanco p-5 shadow-tarjeta sm:grid-cols-3">
            <x-campo nombre="fase" etiqueta="Fase" tipo="select" vacio="Todas" :valor="$filtros['fase']"
                     :opciones="collect($fases)->mapWithKeys(fn ($fase) => [$fase->value => $fase->etiqueta()])->all()" />
            <x-campo nombre="gerente" etiqueta="Gerente" tipo="select" vacio="Todos" :valor="$filtros['gerente']"
                     :opciones="$gerentes->mapWithKeys(fn ($gerente) => [$gerente->id => $gerente->nombre])->all()" />
            <x-campo nombre="estado" etiqueta="Estado" tipo="select" vacio="Todos" :valor="$filtros['estado']"
                     :opciones="collect($estados)->mapWithKeys(fn ($estado) => [$estado->value => $estado->etiqueta()])->all()" />

            <div class="flex flex-wrap items-center gap-4 sm:col-span-3">
                <x-boton tipo="submit">Filtrar</x-boton>
                <x-boton variante="enlace" :href="route('proyectos.index')">Quitar los filtros</x-boton>
            </div>
        </form>
    </search>

    @if ($proyectos->isEmpty())
        <x-estado-vacio titulo="No hay proyectos que mostrar con estos filtros." descripcion="Quita los filtros o registra un proyecto nuevo.">
            <x-boton variante="secundario" :href="route('proyectos.index')">Quitar los filtros</x-boton>
            @can('create', \App\Models\Proyecto::class)
                <x-boton :href="route('proyectos.create')">Registrar proyecto</x-boton>
            @endcan
        </x-estado-vacio>
    @else
        <x-tabla titulo="Portafolio de proyectos" :columnas="['Proyecto', 'Gerente', 'Fase actual', 'Estado']">
            @foreach ($proyectos as $proyecto)
                <tr>
                    <td><a class="font-medium text-marca-700 underline underline-offset-2" href="{{ route('proyectos.show', $proyecto) }}">{{ $proyecto->nombre }}</a></td>
                    <td>{{ $proyecto->gerente?->nombre ?? 'Sin asignar' }}</td>
                    <td>{{ $proyecto->fase_actual->etiqueta() }}</td>
                    <td><x-estado-proyecto :estado="$proyecto->estado" /></td>
                </tr>
            @endforeach
        </x-tabla>

        {{ $proyectos->links('partials.paginacion') }}
    @endif
</x-layout>
