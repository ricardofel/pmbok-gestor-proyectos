{{-- Seguimiento de los riesgos del registro de riesgos (spec 007, FR-013). --}}
@php
    $insignias = ['baja' => 'neutro', 'media' => 'aviso', 'alta' => 'peligro'];
@endphp

<x-tarjeta titulo="Riesgos" class="mb-6">
    @if ($riesgos->isEmpty())
        <p class="text-neutro-600">El registro de riesgos está vacío: se completa en la planificación.</p>
    @else
        <x-tabla titulo="Registro de riesgos"
                 :columnas="$puedeEditar ? ['Riesgo', 'Severidad', 'Respuesta', 'Responsable', 'Estado', 'Acción'] : ['Riesgo', 'Severidad', 'Respuesta', 'Responsable', 'Estado']">
            @foreach ($riesgos as $riesgo)
                <tr>
                    <td>{{ $riesgo->descripcion }}</td>
                    <td>
                        <x-insignia :tipo="$insignias[$riesgo->nivel()->value]">{{ $riesgo->nivel()->etiqueta() }}</x-insignia>
                        <span class="text-sm text-neutro-700">{{ $riesgo->probabilidad }} × {{ $riesgo->impacto }} = {{ $riesgo->severidad() }}</span>
                    </td>
                    <td class="text-sm">{{ $riesgo->respuesta }}</td>
                    <td class="text-sm">{{ $riesgo->responsable }}</td>
                    <td>{{ $riesgo->estado->etiqueta() }}</td>
                    @if ($puedeEditar)
                        <td>
                            @php($abierto = $riesgo->estado === \App\Enums\EstadoRiesgo::Abierto)
                            <form method="POST" action="{{ route('proyectos.riesgos.estado', [$proyecto, $riesgo]) }}">
                                @csrf
                                <input type="hidden" name="estado" value="{{ $abierto ? 'cerrado' : 'abierto' }}">
                                <x-boton tipo="submit" variante="secundario" aria-label="{{ $abierto ? 'Cerrar' : 'Reabrir' }} el riesgo {{ $riesgo->descripcion }}">
                                    {{ $abierto ? 'Cerrar' : 'Reabrir' }}
                                </x-boton>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-tarjeta>
