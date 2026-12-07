{{-- Cuadro de mando del proyecto (spec 005, CU-30) con la base visual (spec 017). --}}
@php($proyecto = $cmi['proyecto'])

<x-layout :titulo="'Cuadro de mando: '.$proyecto->nombre"
          :migas="[['texto' => 'Proyectos', 'url' => route('proyectos.index')], ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)], ['texto' => 'Cuadro de mando']]">
    <x-slot:acciones>
        @include('cmi._imprimir')
        <x-boton variante="secundario" :href="route('proyectos.show', $proyecto)">Volver a la ficha</x-boton>
    </x-slot:acciones>

    <dl class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
            <dt class="text-sm text-neutro-600">Fase actual</dt>
            <dd class="mt-1 text-xl font-semibold text-neutro-900">{{ $proyecto->fase_actual->etiqueta() }}</dd>
            <p class="mt-1 text-sm text-neutro-600">Fase {{ $proyecto->fase_actual->posicion() + 1 }} de {{ count(\App\Enums\Fase::cases()) }}</p>
        </div>
        <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
            <dt class="text-sm text-neutro-600">Estado</dt>
            <dd class="mt-2"><x-estado-proyecto :estado="$proyecto->estado" /></dd>
        </div>
        <div class="rounded-tarjeta border border-neutro-200 bg-blanco p-4 shadow-tarjeta">
            <dt class="text-sm text-neutro-600">Gerente de proyecto</dt>
            <dd class="mt-1 text-xl font-semibold text-neutro-900">{{ $cmi['gerente'] ?? 'Sin asignar' }}</dd>
        </div>
    </dl>

    @if ($cmi['salud'] !== null)
        <x-tarjeta class="mb-6" aria-labelledby="salud">
            <h2 id="salud" class="mb-2 text-lg font-semibold">Salud general</h2>
            <p class="flex flex-wrap items-center gap-3">
                @include('cmi._semaforo', ['semaforo' => $cmi['salud']])
                <span>{{ $cmi['motivo'] ?? 'Todos los indicadores están en verde.' }}</span>
            </p>
        </x-tarjeta>

        <x-tarjeta class="mb-6" aria-labelledby="indicadores">
            <h2 id="indicadores" class="mb-4 text-lg font-semibold">Indicadores</h2>
            <x-tabla titulo="Indicadores del proyecto" :columnas="['Indicador', 'Valor', 'Semáforo', 'Umbrales']">
                @foreach ($cmi['indicadores'] as $indicador)
                    <tr>
                        <th scope="row">{{ $indicador['nombre'] }}</th>
                        <td>{{ $indicador['valor'] }} {{ $indicador['valor'] === 1 ? 'día' : 'días' }}</td>
                        <td>@include('cmi._semaforo', ['semaforo' => $indicador['semaforo']])</td>
                        <td>amarillo desde {{ $indicador['amarillo'] }}, rojo desde {{ $indicador['rojo'] }}</td>
                    </tr>
                @endforeach
            </x-tabla>
        </x-tarjeta>
    @else
        <x-mensaje tipo="info" class="mb-6">El proyecto está archivado: ya no tiene semáforo de salud.</x-mensaje>
    @endif

    <h2 class="mb-3 text-lg font-semibold">Perspectivas del cuadro de mando integral</h2>
    @include('cmi._perspectivas')

    <x-tarjeta aria-labelledby="entregables">
        <h2 id="entregables" class="mb-3 text-lg font-semibold">Entregables obligatorios de {{ $proyecto->fase_actual->etiqueta() }}</h2>

        @php($total = count($cmi['completos']) + count($cmi['pendientes']))
        @if ($total === 0)
            <p class="text-neutro-600">Esta fase no tiene entregables obligatorios.</p>
        @else
            <p class="mb-4">
                <span class="barra" aria-hidden="true"><span style="width: {{ $cmi['porcentaje'] }}%"></span></span>
                {{ count($cmi['completos']) }} de {{ $total }} completos ({{ $cmi['porcentaje'] }} %)
            </p>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <h3 class="mb-2 font-semibold">Pendientes</h3>
                    @forelse ($cmi['pendientes'] as $nombre)
                        @if ($loop->first)<ul class="list-inside list-disc space-y-1 text-neutro-800">@endif
                        <li>{{ $nombre }}</li>
                        @if ($loop->last)</ul>@endif
                    @empty
                        <p class="text-neutro-600">Ninguno.</p>
                    @endforelse
                </div>
                <div>
                    <h3 class="mb-2 font-semibold">Completos</h3>
                    @forelse ($cmi['completos'] as $nombre)
                        @if ($loop->first)<ul class="list-inside list-disc space-y-1 text-neutro-800">@endif
                        <li>{{ $nombre }}</li>
                        @if ($loop->last)</ul>@endif
                    @empty
                        <p class="text-neutro-600">Ninguno todavía.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </x-tarjeta>
</x-layout>
