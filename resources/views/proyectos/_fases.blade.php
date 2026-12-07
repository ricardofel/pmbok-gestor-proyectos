{{-- Fases del proyecto, lo que falta para avanzar, la propuesta y las decisiones (spec 003, FR-007). --}}
@php
    $faseActual = $proyecto->fase_actual;
    $datosActuales = $proyecto->faseEnCurso();
    $pendientes = $proyecto->entregablesPendientes();
    $enCurso = $proyecto->estado === \App\Enums\EstadoProyecto::EnCurso;
    $esperando = $proyecto->estado === \App\Enums\EstadoProyecto::PendienteAprobacion;
@endphp

<section class="tarjeta" aria-labelledby="titulo-fases">
    <h2 id="titulo-fases">Fases</h2>

    <ol>
        @foreach ($proyecto->fases as $datos)
            @php($fase = \App\Enums\Fase::from($datos['fase']))
            <li @if ($fase === $faseActual && ! $proyecto->estaArchivado()) aria-current="step" @endif>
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

    @error('avance')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror
    @error('entregables')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror

    @if ($proyecto->estaArchivado())
        <p>El proyecto está archivado: se puede consultar, pero ya no admite cambios.</p>
    @else
        <h3>Entregables obligatorios de {{ $faseActual->etiqueta() }}</h3>

        @if ($datosActuales['entregables'] === [])
            <p>Esta fase no tiene entregables obligatorios.</p>
        @else
            <ul>
                @foreach ($datosActuales['entregables'] as $entregable)
                    <li>
                        {{ $entregable['nombre'] }}
                        <span class="ayuda">({{ collect($entregable['dominios'])->map(fn ($dominio) => \App\Enums\DominioDesempeno::from($dominio)->etiqueta())->join(', ') }})</span>:
                        <strong>{{ $entregable['completado'] ? 'completado' : 'pendiente' }}</strong>

                        @if ($enCurso)
                            @can('update', $proyecto)
                                <form method="POST" action="{{ route('proyectos.entregables.marcar', [$proyecto, $entregable['clave']]) }}">
                                    @csrf
                                    <input type="hidden" name="completado" value="{{ $entregable['completado'] ? 0 : 1 }}">
                                    <button type="submit" class="boton boton--secundario">
                                        {{ $entregable['completado'] ? 'Marcar como pendiente' : 'Marcar como completado' }}
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($pendientes !== [])
            <p>Para avanzar falta: {{ collect($pendientes)->pluck('nombre')->join(', ', ' y ') }}.</p>
        @else
            <p>No falta ningún entregable obligatorio para avanzar.</p>
        @endif

        @if ($esperando && $datosActuales['propuesta'])
            <p class="aviso" role="status">
                {{ $personas[$datosActuales['propuesta']['usuario_id']] ?? 'El gerente' }} propuso el avance el
                {{ \App\Models\Proyecto::fechaLegible($datosActuales['propuesta']['fecha']) }}@if ($datosActuales['propuesta']['comentario']): «{{ $datosActuales['propuesta']['comentario'] }}»@endif.
                Espera la decisión de un Aprobador.
            </p>

            @can('aprobar', $proyecto)
                <form method="POST" action="{{ route('proyectos.avance.aprobar', $proyecto) }}" novalidate>
                    @csrf
                    <div class="campo">
                        <label for="comentario">Comentario de tu decisión</label>
                        <textarea id="comentario" name="comentario" maxlength="1000" required rows="3"
                            @error('comentario') aria-invalid="true" aria-describedby="comentario-error" @enderror>{{ old('comentario') }}</textarea>
                        @error('comentario')
                            <p class="error" id="comentario-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="acciones">
                        <button type="submit" class="boton">Aprobar el avance</button>
                        <button type="submit" class="boton boton--peligro" formaction="{{ route('proyectos.avance.rechazar', $proyecto) }}">Rechazar</button>
                    </div>
                </form>
            @endcan
        @elseif ($enCurso)
            @can('update', $proyecto)
                <form method="POST" action="{{ route('proyectos.avance.proponer', $proyecto) }}" novalidate>
                    @csrf
                    <div class="campo">
                        <label for="comentario">Comentario para el Aprobador (opcional)</label>
                        <textarea id="comentario" name="comentario" maxlength="1000" rows="2"
                            @error('comentario') aria-invalid="true" aria-describedby="comentario-error" @enderror>{{ old('comentario') }}</textarea>
                        @error('comentario')
                            <p class="error" id="comentario-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="boton">
                        {{ $faseActual->siguiente() ? 'Proponer el paso a '.$faseActual->siguiente()->etiqueta() : 'Proponer el cierre y archivo del proyecto' }}
                    </button>
                </form>
            @endcan
        @endif
    @endif

    <h3>Historial de decisiones</h3>
    @php($decisiones = collect($proyecto->fases)->flatMap(fn ($datos) => collect($datos['aprobaciones'])->map(fn ($decision) => [...$decision, 'fase' => $datos['fase']])))
    @if ($decisiones->isEmpty())
        <p>Todavía no hay decisiones sobre el avance.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Fase</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Aprobador</th>
                    <th scope="col">Decisión</th>
                    <th scope="col">Comentario</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($decisiones as $decision)
                    <tr>
                        <td>{{ \App\Enums\Fase::from($decision['fase'])->etiqueta() }}</td>
                        <td>{{ \App\Models\Proyecto::fechaLegible($decision['fecha']) }}</td>
                        <td>{{ $personas[$decision['usuario_id']] ?? 'Persona eliminada' }}</td>
                        <td>{{ $decision['aprobada'] ? 'Aprobado' : 'Rechazado' }}</td>
                        <td>{{ $decision['comentario'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
