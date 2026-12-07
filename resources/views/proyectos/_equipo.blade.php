{{-- Equipo del proyecto: Aprobadores y Miembros (spec 003, CU-39), con la base visual (spec 017). --}}
@php($puedeEditar = auth()->user()?->can('update', $proyecto) ?? false)

<x-tarjeta aria-labelledby="titulo-equipo">
    <h2 id="titulo-equipo" class="mb-4 text-lg font-semibold">Equipo</h2>

    @unless ($miembros->contains(fn ($membresia) => $membresia->rol === \App\Enums\RolProyecto::Aprobador))
        <x-mensaje tipo="aviso" class="mb-4">El proyecto no tiene ningún Aprobador: sin él no se puede proponer el avance de fase.</x-mensaje>
    @endunless

    @if ($miembros->isEmpty())
        <p class="mb-4 text-neutro-600">Todavía no hay nadie en el equipo.</p>
    @else
        <x-tabla titulo="Personas del equipo" class="mb-6"
                 :columnas="$puedeEditar ? ['Persona', 'Papel', 'Acciones'] : ['Persona', 'Papel']">
            @foreach ($miembros as $membresia)
                <tr @class(['text-neutro-500' => ! ($membresia->usuario?->activo ?? false)])>
                    <td>{{ $membresia->usuario?->nombre ?? 'Persona eliminada' }}</td>
                    <td>{{ $membresia->rol->etiqueta() }}</td>
                    @if ($puedeEditar)
                        <td>
                            <div class="flex flex-wrap items-end gap-2">
                                <form method="POST" action="{{ route('proyectos.miembros.update', [$proyecto, $membresia]) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="flex flex-col gap-1">
                                        <label for="papel-{{ $membresia->id }}" class="text-sm font-medium text-neutro-800">Papel de {{ $membresia->usuario?->nombre }}</label>
                                        <select id="papel-{{ $membresia->id }}" name="rol" class="rounded-control border border-neutro-400 bg-blanco px-3 py-2">
                                            @foreach ($papeles as $papel)
                                                <option value="{{ $papel->value }}" @selected($membresia->rol === $papel)>{{ $papel->etiqueta() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <x-boton tipo="submit" variante="secundario">Cambiar</x-boton>
                                </form>
                                <form method="POST" action="{{ route('proyectos.miembros.destroy', [$proyecto, $membresia]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-boton tipo="submit" variante="peligro" aria-label="Quitar a {{ $membresia->usuario?->nombre }} del equipo">Quitar</x-boton>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-tabla>
    @endif

    @if ($puedeEditar)
        <h3 class="mb-2 font-semibold">Añadir al equipo</h3>
        @if ($candidatos->isEmpty())
            <p class="text-neutro-600">No hay más personas activas que se puedan añadir.</p>
        @else
            <form method="POST" action="{{ route('proyectos.miembros.store', $proyecto) }}" novalidate class="grid items-end gap-x-4 sm:grid-cols-[1fr_1fr_auto]">
                @csrf
                <x-campo nombre="usuario_id" etiqueta="Persona" tipo="select" vacio="Elige a una persona" requerido
                         :opciones="$candidatos->mapWithKeys(fn ($candidato) => [$candidato->id => $candidato->nombre.' ('.$candidato->correo.')'])->all()" />
                <x-campo nombre="rol" etiqueta="Papel" tipo="select" :vacio="false" requerido
                         :opciones="collect($papeles)->mapWithKeys(fn ($papel) => [$papel->value => $papel->etiqueta()])->all()" />
                <div class="mb-5">
                    <x-boton tipo="submit">Añadir</x-boton>
                </div>
            </form>
        @endif
    @endif
</x-tarjeta>
