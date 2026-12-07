{{-- Incidentes de la ejecución (spec 007, CU-21). --}}
@php
    $prioridades = collect(\App\Enums\PrioridadIncidente::cases())->mapWithKeys(fn ($prioridad) => [$prioridad->value => $prioridad->etiqueta()])->all();
    $insignias = ['baja' => 'neutro', 'media' => 'aviso', 'alta' => 'peligro'];
@endphp

<x-tarjeta titulo="Incidentes" class="mb-6">
    @if ($incidentes->isEmpty())
        <p class="mb-4 text-neutro-600">No hay incidentes registrados.</p>
    @else
        <x-tabla titulo="Incidentes del proyecto" class="mb-4" :columnas="['Incidente', 'Prioridad', 'Responsable', 'Estado', 'Resolución']">
            @foreach ($incidentes as $incidente)
                @php($esEste = old('_incidente') === $incidente->id)
                <tr>
                    <td>{{ $incidente->descripcion }}</td>
                    <td><x-insignia :tipo="$insignias[$incidente->prioridad->value]">{{ $incidente->prioridad->etiqueta() }}</x-insignia></td>
                    <td>{{ $incidente->responsable ?? '—' }}</td>
                    <td>{{ $incidente->estado->etiqueta() }}</td>
                    <td class="text-sm">
                        @if ($incidente->estado === \App\Enums\EstadoIncidente::Resuelto)
                            {{ $incidente->resolucion }}
                            ({{ $incidente->fecha_resolucion?->timezone(config('app.timezone'))->format('d/m/Y') }})
                        @elseif ($puedeEditar)
                            <details @if ($esEste) open @endif>
                                <summary class="cursor-pointer font-medium text-marca-700">Resolver</summary>
                                <form method="POST" action="{{ route('proyectos.incidentes.resolver', [$proyecto, $incidente]) }}" class="mt-2" novalidate>
                                    @csrf
                                    <input type="hidden" name="_incidente" value="{{ $incidente->id }}">
                                    <x-campo nombre="resolucion" etiqueta="Cómo se resolvió" tipo="textarea" requerido maxlength="2000"
                                             id="resolucion-{{ $incidente->id }}" :error="$esEste ? null : ''" />
                                    <x-boton tipo="submit" variante="secundario">Marcar como resuelto</x-boton>
                                </form>
                            </details>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-tabla>
    @endif

    @if ($puedeEditar)
        <h3 class="mb-2 font-semibold">Registrar un incidente</h3>
        <form method="POST" action="{{ route('proyectos.incidentes.store', $proyecto) }}" novalidate class="grid gap-x-4 md:grid-cols-2">
            @csrf
            <div class="md:col-span-2">
                <x-campo nombre="descripcion" etiqueta="Descripción" tipo="textarea" requerido maxlength="2000" />
            </div>
            <x-campo nombre="prioridad" etiqueta="Prioridad" tipo="select" :vacio="false" requerido valor="media" :opciones="$prioridades" />
            <x-campo nombre="responsable" etiqueta="Responsable" maxlength="200" ayuda="Persona o área que lo atiende." />
            <div class="md:col-span-2">
                <x-boton tipo="submit">Registrar incidente</x-boton>
            </div>
        </form>
    @endif
</x-tarjeta>
