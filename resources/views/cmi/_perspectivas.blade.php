{{-- Las cuatro perspectivas del Balanced Scorecard (spec 010) con los datos de las fases. --}}
<div class="mb-6 grid gap-4 lg:grid-cols-2">
    @foreach ($perspectivas as $perspectiva)
        <x-tarjeta :titulo="$perspectiva['nombre']">
            <dl class="divide-y divide-neutro-200">
                @foreach ($perspectiva['medidas'] as $medida)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <dt class="text-neutro-700">{{ $medida['nombre'] }}</dt>
                        <dd class="flex items-center gap-2 font-semibold text-neutro-900">
                            {{ $medida['valor'] }}
                            @if ($medida['semaforo'] !== null)
                                @include('cmi._semaforo', ['semaforo' => $medida['semaforo']])
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-tarjeta>
    @endforeach
</div>
