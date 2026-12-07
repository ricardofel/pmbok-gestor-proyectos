{{-- Bitácora de auditoría (spec 002, CU-04) con la base visual (spec 017). --}}
<x-layout titulo="Bitácora">
    <search>
        <form method="GET" action="{{ route('auditoria.index') }}" novalidate
              class="mb-6 grid gap-x-4 rounded-tarjeta border border-neutro-200 bg-blanco p-5 shadow-tarjeta sm:grid-cols-2 lg:grid-cols-5">
            <x-campo nombre="autor" etiqueta="Autor" tipo="select" vacio="Todos" :valor="$filtros['autor']"
                     :opciones="[$autorSistema => 'Sistema'] + $autores->mapWithKeys(fn ($autor) => [$autor->id => $autor->nombre])->all()" />
            <x-campo nombre="accion" etiqueta="Acción" tipo="select" vacio="Todas" :valor="$filtros['accion']"
                     :opciones="collect($acciones)->mapWithKeys(fn ($accion) => [$accion->value => $accion->etiqueta()])->all()" />
            <x-campo nombre="entidad" etiqueta="Tipo de registro" tipo="select" vacio="Todos" :valor="$filtros['entidad']"
                     :opciones="collect($entidades)->mapWithKeys(fn ($entidad) => [$entidad => $entidad])->all()" />
            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde']" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta']" />

            <div class="flex flex-wrap items-center gap-4 sm:col-span-2 lg:col-span-5">
                <x-boton tipo="submit">Filtrar</x-boton>
                <x-boton variante="enlace" :href="route('auditoria.index')">Quitar los filtros</x-boton>
            </div>
        </form>
    </search>

    @if ($registros->isEmpty())
        <x-estado-vacio titulo="No hay registros que cumplan estos filtros." descripcion="Cambia o quita los filtros para ver más registros.">
            <x-boton variante="secundario" :href="route('auditoria.index')">Quitar los filtros</x-boton>
        </x-estado-vacio>
    @else
        <x-tabla titulo="Registros de la bitácora" :columnas="['Fecha y hora', 'Autor', 'Acción', 'Registro', 'Valor anterior', 'Valor nuevo']">
            @foreach ($registros as $registro)
                <tr class="align-top">
                    <td><time datetime="{{ $registro->fecha->toIso8601String() }}">{{ $registro->fecha->format('d/m/Y H:i:s') }}</time></td>
                    <td>{{ $registro->autor?->nombre ?? 'Sistema' }}</td>
                    <td>{{ $registro->accion->etiqueta() }}</td>
                    <td>{{ $registro->entidad }} <span class="text-sm text-neutro-600">{{ $registro->entidad_id }}</span></td>
                    <td>@include('auditoria._valores', ['valores' => $registro->valor_anterior])</td>
                    <td>@include('auditoria._valores', ['valores' => $registro->valor_nuevo])</td>
                </tr>
            @endforeach
        </x-tabla>

        {{ $registros->links('partials.paginacion') }}
    @endif
</x-layout>
