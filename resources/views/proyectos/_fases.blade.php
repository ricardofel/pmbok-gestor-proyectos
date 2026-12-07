{{-- Fases del proyecto, lo que falta para avanzar, la propuesta y las decisiones (spec 003, FR-007), con la base visual (spec 017). --}}
@php
    $faseActual = $proyecto->fase_actual;
    $datosActuales = $proyecto->faseEnCurso();
    $pendientes = $proyecto->entregablesPendientes();
    $enCurso = $proyecto->estado === \App\Enums\EstadoProyecto::EnCurso;
    $esperando = $proyecto->estado === \App\Enums\EstadoProyecto::PendienteAprobacion;
@endphp

<x-tarjeta class="mb-6" aria-labelledby="titulo-fases">
    <h2 id="titulo-fases" class="mb-4 text-lg font-semibold">Fases</h2>

    <ol class="mb-6 grid gap-2 sm:grid-cols-5">
        @foreach ($proyecto->fases as $datos)
            @php($fase = \App\Enums\Fase::from($datos['fase']))
            @php($esActual = $fase === $faseActual && ! $proyecto->estaArchivado())
            <li @if ($esActual) aria-current="step" @endif
                @class([
                    'rounded-control border px-3 py-2 text-sm',
                    'border-marca-600 bg-marca-50 text-marca-800' => $esActual,
                    'border-exito-300 bg-exito-50 text-exito-800' => ! $esActual && $datos['completada'],
                    'border-neutro-200 text-neutro-600' => ! $esActual && ! $datos['completada'],
                ])>
                <strong>{{ $fase->etiqueta() }}</strong>:
                @if ($datos['completada'])
                    completada
                @elseif ($fase === $faseActual)
                    fase actual
                @else
                    por venir
                @endif
            </li>
        @endforeach
    </ol>

    <div class="space-y-3">
        @error('avance')
            <x-mensaje tipo="error">{{ $message }}</x-mensaje>
        @enderror
        @error('entregables')
            <x-mensaje tipo="error">{{ $message }}</x-mensaje>
        @enderror
    </div>

    @if ($proyecto->estaArchivado())
        <x-mensaje tipo="info">El proyecto está archivado: se puede consultar, pero ya no admite cambios.</x-mensaje>
    @else
        <h3 class="mt-4 mb-2 font-semibold">Entregables obligatorios de {{ $faseActual->etiqueta() }}</h3>

        @if ($datosActuales['entregables'] === [])
            <p class="mb-4 text-neutro-600">Esta fase no tiene entregables obligatorios.</p>
        @else
            <ul class="mb-4 divide-y divide-neutro-200">
                @foreach ($datosActuales['entregables'] as $entregable)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>
                            {{ $entregable['nombre'] }}
                            <span class="text-sm text-neutro-600">({{ collect($entregable['dominios'])->map(fn ($dominio) => \App\Enums\DominioDesempeno::from($dominio)->etiqueta())->join(', ') }})</span>:
                            <x-insignia :tipo="$entregable['completado'] ? 'exito' : 'aviso'">{{ $entregable['completado'] ? 'completado' : 'pendiente' }}</x-insignia>
                        </span>

                        @if (in_array($entregable['clave'], \App\Services\Fases::ENTREGABLES_AUTOMATICOS, true))
                            <span class="text-sm text-neutro-600">Se completa desde la pantalla de la fase.</span>
                        @elseif ($enCurso)
                            @can('update', $proyecto)
                                <form method="POST" action="{{ route('proyectos.entregables.marcar', [$proyecto, $entregable['clave']]) }}">
                                    @csrf
                                    <input type="hidden" name="completado" value="{{ $entregable['completado'] ? 0 : 1 }}">
                                    <x-boton tipo="submit" variante="secundario">
                                        {{ $entregable['completado'] ? 'Marcar como pendiente' : 'Marcar como completado' }}
                                    </x-boton>
                                </form>
                            @endcan
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($pendientes !== [])
            <x-mensaje tipo="aviso" class="mb-4">Para avanzar falta: {{ collect($pendientes)->pluck('nombre')->join(', ', ' y ') }}.</x-mensaje>
        @else
            <x-mensaje tipo="exito" class="mb-4">No falta ningún entregable obligatorio para avanzar.</x-mensaje>
        @endif

        @if ($esperando && $datosActuales['propuesta'])
            <x-mensaje tipo="info" class="mb-4">
                {{ $personas[$datosActuales['propuesta']['usuario_id']] ?? 'El gerente' }} propuso el avance el
                {{ \App\Models\Proyecto::fechaLegible($datosActuales['propuesta']['fecha']) }}@if ($datosActuales['propuesta']['comentario']): «{{ $datosActuales['propuesta']['comentario'] }}»@endif.
                Espera la decisión de un Aprobador.
            </x-mensaje>

            @can('aprobar', $proyecto)
                <form method="POST" action="{{ route('proyectos.avance.aprobar', $proyecto) }}" novalidate>
                    @csrf
                    <x-campo nombre="comentario" id="comentario" etiqueta="Comentario de tu decisión" tipo="textarea" maxlength="1000" rows="3" requerido />
                    <div class="flex flex-wrap items-center gap-2">
                        <x-boton tipo="submit">Aprobar el avance</x-boton>
                        <x-boton tipo="submit" variante="peligro" formaction="{{ route('proyectos.avance.rechazar', $proyecto) }}">Rechazar</x-boton>
                    </div>
                </form>
            @endcan
        @elseif ($enCurso)
            @can('update', $proyecto)
                <form method="POST" action="{{ route('proyectos.avance.proponer', $proyecto) }}" novalidate>
                    @csrf
                    <x-campo nombre="comentario" id="comentario" etiqueta="Comentario para el Aprobador (opcional)" tipo="textarea" maxlength="1000" rows="2" />
                    <x-boton tipo="submit">
                        {{ $faseActual->siguiente() ? 'Proponer el paso a '.$faseActual->siguiente()->etiqueta() : 'Proponer el cierre y archivo del proyecto' }}
                    </x-boton>
                </form>
            @endcan
        @endif
    @endif

    <h3 class="mt-6 mb-2 font-semibold">Historial de decisiones</h3>
    @php($decisiones = collect($proyecto->fases)->flatMap(fn ($datos) => collect($datos['aprobaciones'])->map(fn ($decision) => [...$decision, 'fase' => $datos['fase']])))
    @if ($decisiones->isEmpty())
        <p class="text-neutro-600">Todavía no hay decisiones sobre el avance.</p>
    @else
        <x-tabla titulo="Decisiones sobre el avance" :columnas="['Fase', 'Fecha', 'Aprobador', 'Decisión', 'Comentario']">
            @foreach ($decisiones as $decision)
                <tr>
                    <td>{{ \App\Enums\Fase::from($decision['fase'])->etiqueta() }}</td>
                    <td>{{ \App\Models\Proyecto::fechaLegible($decision['fecha']) }}</td>
                    <td>{{ $personas[$decision['usuario_id']] ?? 'Persona eliminada' }}</td>
                    <td><x-insignia :tipo="$decision['aprobada'] ? 'exito' : 'peligro'">{{ $decision['aprobada'] ? 'Aprobado' : 'Rechazado' }}</x-insignia></td>
                    <td>{{ $decision['comentario'] }}</td>
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-tarjeta>
