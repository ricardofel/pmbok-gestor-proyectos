{{-- Historial de versiones de cada línea base (spec 007, FR-010). --}}
<x-tarjeta titulo="Versiones de las líneas base" class="mb-6">
    @foreach (\App\Enums\TipoLineaBase::cases() as $tipo)
        <h3 class="mb-2 mt-2 font-semibold">{{ $tipo->etiqueta() }}</h3>
        @if ($versiones[$tipo->value]->isEmpty())
            <p class="mb-4 text-sm text-neutro-600">Sin versiones aprobadas.</p>
        @else
            <x-tabla :titulo="'Versiones de la línea base de '.mb_strtolower($tipo->etiqueta())" class="mb-4"
                     :columnas="['Versión', 'Aprobada el', $tipo === \App\Enums\TipoLineaBase::Costo ? 'Total' : 'Filas', 'Origen']">
                @foreach ($versiones[$tipo->value] as $linea)
                    <tr>
                        <td>
                            Versión {{ $linea->version }}
                            @if ($linea->vigente)
                                <x-insignia tipo="exito">Vigente</x-insignia>
                            @endif
                        </td>
                        <td>{{ $linea->fecha_aprobacion?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>
                            @if ($tipo === \App\Enums\TipoLineaBase::Costo)
                                {{ number_format($linea->montoTotal(), 2, ',', '.') }}
                            @else
                                {{ count($linea->snapshot['elementos'] ?? $linea->snapshot['actividades'] ?? []) }}
                            @endif
                        </td>
                        <td>{{ $linea->solicitud_cambio_id ? 'Solicitud de cambio' : 'Planificación' }}</td>
                    </tr>
                @endforeach
            </x-tabla>
        @endif
    @endforeach
</x-tarjeta>
