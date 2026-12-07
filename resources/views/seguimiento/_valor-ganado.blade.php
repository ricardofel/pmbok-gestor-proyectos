{{-- Valor ganado: último corte con CPI y SPI en semáforo e historial (spec 007, CU-24, FR-007). --}}
@php
    $numero = fn (?float $valor): string => $valor === null ? 'Sin datos' : number_format($valor, 2, ',', '.');
    $ultimo = $cortes->first();
@endphp

<x-tarjeta titulo="Valor ganado" class="mb-6">
    @if ($puedeEditar)
        <form method="POST" action="{{ route('proyectos.cortes.store', $proyecto) }}" class="mb-4 flex flex-wrap items-center gap-3">
            @csrf
            <x-boton tipo="submit">Tomar el corte de hoy</x-boton>
            <p class="text-sm text-neutro-600">Usa las líneas base vigentes, el avance de las tareas y los costos registrados hasta hoy. Si ya hay un corte de hoy, lo actualiza.</p>
        </form>
    @endif

    @if ($ultimo === null)
        <x-estado-vacio titulo="Todavía no hay ningún corte" descripcion="El gerente toma el primero cuando el proyecto tiene sus líneas base de costo y de cronograma aprobadas." />
    @else
        <h3 class="mb-2 font-semibold">Corte del {{ $ultimo->fecha_corte->format('d/m/Y') }}</h3>
        <dl class="mb-6 grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
            <dt class="font-semibold">Presupuesto (BAC)</dt>
            <dd>{{ $numero($ultimo->bac) }}</dd>
            <dt class="font-semibold">Valor planificado (PV)</dt>
            <dd>{{ $numero($ultimo->pv) }}</dd>
            <dt class="font-semibold">Valor ganado (EV)</dt>
            <dd>{{ $numero($ultimo->ev) }}</dd>
            <dt class="font-semibold">Costo real (AC)</dt>
            <dd>{{ $numero($ultimo->ac) }}</dd>
            <dt class="font-semibold">Variación del costo (CV)</dt>
            <dd>{{ $numero($ultimo->cv()) }}</dd>
            <dt class="font-semibold">Variación del cronograma (SV)</dt>
            <dd>{{ $numero($ultimo->sv()) }}</dd>
            @foreach (['CPI' => $ultimo->cpi(), 'SPI' => $ultimo->spi()] as $sigla => $indice)
                <dt class="font-semibold">{{ $sigla }}</dt>
                <dd class="flex flex-wrap items-center gap-3">
                    <span>{{ $numero($indice) }}</span>
                    @if ($semaforo = $valorGanado->semaforo($indice))
                        <x-semaforo :estado="$semaforo->value" />
                    @endif
                </dd>
            @endforeach
            <dt class="font-semibold">Estimación a la conclusión (EAC)</dt>
            <dd>{{ $numero($ultimo->eac()) }}</dd>
            <dt class="font-semibold">Estimación hasta concluir (ETC)</dt>
            <dd>{{ $numero($ultimo->etc()) }}</dd>
            <dt class="font-semibold">Variación a la conclusión (VAC)</dt>
            <dd>{{ $numero($ultimo->vac()) }}</dd>
        </dl>

        <x-tabla titulo="Historial de cortes" :columnas="['Fecha', 'PV', 'EV', 'AC', 'CPI', 'SPI']">
            @foreach ($cortes as $corte)
                <tr>
                    <td>{{ $corte->fecha_corte->format('d/m/Y') }}</td>
                    <td>{{ $numero($corte->pv) }}</td>
                    <td>{{ $numero($corte->ev) }}</td>
                    <td>{{ $numero($corte->ac) }}</td>
                    <td>{{ $numero($corte->cpi()) }}</td>
                    <td>{{ $numero($corte->spi()) }}</td>
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-tarjeta>
