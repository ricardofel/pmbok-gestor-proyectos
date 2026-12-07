{{-- Entregables para el cliente y su conformidad (spec 007, CU-22 y CU-23). --}}
@php
    $insignias = ['pendiente' => 'neutro', 'presentado' => 'info', 'aceptado' => 'exito', 'rechazado' => 'peligro'];
@endphp

<x-tarjeta titulo="Entregables para el cliente" class="mb-6">
    @if ($entregables->isEmpty())
        <p class="mb-4 text-neutro-600">Todavía no hay entregables.</p>
    @else
        <x-tabla titulo="Entregables y conformidad del cliente" class="mb-4"
                 :columnas="$puedeEditar ? ['Entregable', 'Estado', 'Última conformidad', 'Acciones'] : ['Entregable', 'Estado', 'Última conformidad']">
            @foreach ($entregables as $entregable)
                @php($ultima = collect($entregable->evidencias)->last())
                <tr>
                    <td>{{ $entregable->nombre }}</td>
                    <td><x-insignia :tipo="$insignias[$entregable->estado->value]">{{ $entregable->estado->etiqueta() }}</x-insignia></td>
                    <td class="text-sm">
                        @if ($ultima)
                            {{ $ultima['aceptado'] ? 'Aceptado' : 'Rechazado' }} el {{ \App\Models\Proyecto::fechaLegible($ultima['fecha']) }}.
                            @if ($ultima['comentario'])
                                «{{ $ultima['comentario'] }}»
                            @endif
                            @if ($ultima['motivo'])
                                Motivo: {{ $ultima['motivo'] }}
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    @if ($puedeEditar)
                        <td>
                            @if (in_array($entregable->estado, [\App\Enums\EstadoEntregable::Pendiente, \App\Enums\EstadoEntregable::Rechazado], true))
                                <form method="POST" action="{{ route('proyectos.entregables.presentar', [$proyecto, $entregable]) }}">
                                    @csrf
                                    <x-boton tipo="submit" variante="secundario">Presentar al cliente</x-boton>
                                </form>
                            @elseif ($entregable->estado === \App\Enums\EstadoEntregable::Presentado)
                                <div class="flex flex-wrap gap-2">
                                    <x-boton command="show-modal" commandfor="acepta-{{ $entregable->id }}">Aceptado por el cliente</x-boton>
                                    <x-boton variante="peligro" command="show-modal" commandfor="rechaza-{{ $entregable->id }}">Rechazado por el cliente</x-boton>
                                </div>
                                <x-dialogo-confirmacion id="acepta-{{ $entregable->id }}" titulo="¿Registrar la aceptación del cliente?" variante="primario"
                                                        texto-confirmar="Registrar la aceptación" :accion="route('proyectos.entregables.conformidad', [$proyecto, $entregable])">
                                    <input type="hidden" name="aceptado" value="1">
                                    <x-campo nombre="comentario" etiqueta="Comentario del cliente" tipo="textarea" id="comentario-acepta-{{ $entregable->id }}" maxlength="2000" />
                                </x-dialogo-confirmacion>
                                <x-dialogo-confirmacion id="rechaza-{{ $entregable->id }}" titulo="¿Registrar el rechazo del cliente?"
                                                        texto-confirmar="Registrar el rechazo" :accion="route('proyectos.entregables.conformidad', [$proyecto, $entregable])">
                                    <input type="hidden" name="aceptado" value="0">
                                    <x-campo nombre="motivo" etiqueta="Motivo del rechazo" tipo="textarea" requerido id="motivo-rechaza-{{ $entregable->id }}" maxlength="2000" />
                                    <x-campo nombre="comentario" etiqueta="Comentario del cliente" tipo="textarea" id="comentario-rechaza-{{ $entregable->id }}" maxlength="2000" />
                                </x-dialogo-confirmacion>
                            @else
                                —
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-tabla>
    @endif

    @if ($puedeEditar)
        <form method="POST" action="{{ route('proyectos.entregables.store', $proyecto) }}" novalidate class="grid items-end gap-x-4 sm:grid-cols-[1fr_auto]">
            @csrf
            <x-campo nombre="nombre" etiqueta="Nuevo entregable" requerido maxlength="200" />
            <div class="mb-5">
                <x-boton tipo="submit">Registrar entregable</x-boton>
            </div>
        </form>
    @endif
</x-tarjeta>
