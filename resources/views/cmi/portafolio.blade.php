{{-- Cuadro de mando del portafolio (spec 005, CU-31) con la base visual (spec 017). --}}
<x-layout titulo="Cuadro de mando del portafolio">
    <x-slot:acciones>
        @include('cmi._imprimir')
    </x-slot:acciones>

    @if ($cmi['totales']['proyectos'] === 0)
        <x-estado-vacio titulo="Todavía no hay proyectos registrados." descripcion="Registra el primer proyecto para ver las métricas del portafolio.">
            @can('create', \App\Models\Proyecto::class)
                <x-boton :href="route('proyectos.create')">Registrar proyecto</x-boton>
            @endcan
        </x-estado-vacio>
    @else
        <dl class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
                <dt class="text-sm text-neutro-600">Proyectos</dt>
                <dd class="mt-1 text-2xl font-semibold text-neutro-900">{{ $cmi['totales']['proyectos'] }}</dd>
            </div>
            <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
                <dt class="text-sm text-neutro-600">En curso</dt>
                <dd class="mt-1 text-2xl font-semibold text-neutro-900">{{ $cmi['totales']['en_curso'] }}</dd>
            </div>
            <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
                <dt class="text-sm text-neutro-600">Esperando aprobación</dt>
                <dd class="mt-1 text-2xl font-semibold text-neutro-900">{{ $cmi['totales']['pendiente_aprobacion'] }}</dd>
            </div>
            <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
                <dt class="text-sm text-neutro-600">Archivados</dt>
                <dd class="mt-1 text-2xl font-semibold text-neutro-900">{{ $cmi['totales']['archivados'] }}</dd>
            </div>
        </dl>

        <x-tarjeta class="mb-6" aria-labelledby="alertas">
            <h2 id="alertas" class="mb-3 text-lg font-semibold">Proyectos con alerta</h2>
            @forelse ($cmi['alertas'] as $alerta)
                @if ($loop->first)<ul class="divide-y divide-neutro-200">@endif
                <li class="flex flex-wrap items-center gap-x-2 gap-y-1 py-2">
                    <a class="font-medium text-marca-700 underline underline-offset-2" href="{{ route('proyectos.cmi', $alerta['proyecto']) }}">{{ $alerta['proyecto']->nombre }}</a>
                    <span aria-hidden="true">·</span>
                    @include('cmi._semaforo', ['semaforo' => $alerta['salud']])
                    <span aria-hidden="true">·</span>
                    <span>{{ $alerta['motivo'] }}</span>
                    <span class="text-sm text-neutro-600">({{ $alerta['gerente'] ?? 'Sin gerente' }}, {{ $alerta['proyecto']->fase_actual->etiqueta() }})</span>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <p class="text-neutro-600">Ningún proyecto tiene alertas.</p>
            @endforelse
        </x-tarjeta>

        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <x-tarjeta aria-labelledby="por-fase">
                <h2 id="por-fase" class="mb-1 text-lg font-semibold">Proyectos por fase</h2>
                <p class="mb-4 text-sm text-neutro-600">Sin contar los archivados.</p>
                @include('cmi._barras', [
                    'titulo' => 'Distribución por fase',
                    'columna' => 'Fase',
                    'filas' => array_map(fn (array $fila): array => ['etiqueta' => $fila['fase']->etiqueta(), 'valor' => $fila['proyectos']], $cmi['por_fase']),
                ])
            </x-tarjeta>

            <x-tarjeta aria-labelledby="por-salud">
                <h2 id="por-salud" class="mb-1 text-lg font-semibold">Salud de los proyectos</h2>
                <p class="mb-4 text-sm text-neutro-600">Los archivados no tienen semáforo.</p>
                @include('cmi._barras', [
                    'titulo' => 'Distribución por salud',
                    'columna' => 'Semáforo',
                    'filas' => array_map(fn (array $fila): array => ['etiqueta' => $fila['semaforo']->etiqueta(), 'valor' => $fila['proyectos'], 'semaforo' => $fila['semaforo']], $cmi['por_salud']),
                ])
            </x-tarjeta>
        </div>

        <x-tarjeta aria-labelledby="por-gerente">
            <h2 id="por-gerente" class="mb-1 text-lg font-semibold">Proyectos por gerente</h2>
            <p class="mb-4 text-sm text-neutro-600">Incluye los archivados; solo los que siguen abiertos pueden estar en alerta.</p>
            @php($maximo = max([1, ...array_column($cmi['por_gerente'], 'proyectos')]))
            <x-tabla titulo="Distribución por gerente" :columnas="['Gerente', 'Proyectos', 'En alerta']">
                @foreach ($cmi['por_gerente'] as $fila)
                    <tr>
                        <th scope="row">{{ $fila['gerente'] }}</th>
                        <td>
                            <span class="barra" aria-hidden="true"><span style="width: {{ intdiv(100 * $fila['proyectos'], $maximo) }}%"></span></span>
                            {{ $fila['proyectos'] }}
                        </td>
                        <td>{{ $fila['en_alerta'] }}</td>
                    </tr>
                @endforeach
            </x-tabla>
        </x-tarjeta>

        <x-tarjeta class="mt-6" aria-labelledby="presupuesto">
            <h2 id="presupuesto" class="mb-3 text-lg font-semibold">Presupuesto total frente al ejecutado</h2>
            <p>
                Aprobado: <strong>${{ number_format($presupuesto['total'], 2) }}</strong> ·
                Ejecutado: <strong>${{ number_format($presupuesto['ejecutado'], 2) }}</strong>
                @if ($presupuesto['total'] > 0)
                    ({{ number_format(100 * $presupuesto['ejecutado'] / $presupuesto['total'], 1) }} %)
                @endif
            </p>
        </x-tarjeta>

        <x-tarjeta class="mt-6" aria-labelledby="ranking">
            <h2 id="ranking" class="mb-3 text-lg font-semibold">Ranking de salud de los proyectos activos</h2>
            <x-tabla titulo="Ranking de salud" :columnas="['#', 'Proyecto', 'Fase', 'Salud', 'Motivo']">
                @foreach ($ranking as $fila)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <th scope="row"><a class="text-marca-700 underline underline-offset-2" href="{{ route('proyectos.cmi', $fila['proyecto']) }}">{{ $fila['proyecto']->nombre }}</a></th>
                        <td>{{ $fila['proyecto']->fase_actual->etiqueta() }}</td>
                        <td>@if ($fila['salud'] !== null) @include('cmi._semaforo', ['semaforo' => $fila['salud']]) @endif</td>
                        <td>{{ $fila['motivo'] ?? 'Sin alertas.' }}</td>
                    </tr>
                @endforeach
            </x-tabla>
        </x-tarjeta>
    @endif
</x-layout>
