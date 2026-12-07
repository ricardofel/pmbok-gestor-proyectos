@extends('layouts.app')

@php($proyecto = $cmi['proyecto'])

@section('titulo', 'Cuadro de mando: '.$proyecto->nombre)

@section('contenido')
    <div class="acciones">
        <h1>Cuadro de mando: {{ $proyecto->nombre }}</h1>
        <a class="boton boton--secundario" href="{{ route('proyectos.show', $proyecto) }}">Volver a la ficha</a>
    </div>

    <dl class="cifras">
        <div>
            <dt>Fase actual</dt>
            <dd>{{ $proyecto->fase_actual->etiqueta() }}</dd>
            <p>Fase {{ $proyecto->fase_actual->posicion() + 1 }} de {{ count(\App\Enums\Fase::cases()) }}</p>
        </div>
        <div>
            <dt>Estado</dt>
            <dd>{{ $proyecto->estado->etiqueta() }}</dd>
        </div>
        <div>
            <dt>Gerente de proyecto</dt>
            <dd>{{ $cmi['gerente'] ?? 'Sin asignar' }}</dd>
        </div>
    </dl>

    @if ($cmi['salud'] !== null)
        <section class="tarjeta" aria-labelledby="salud">
            <h2 id="salud">Salud general</h2>
            <p>
                @include('cmi._semaforo', ['semaforo' => $cmi['salud']])
                {{ $cmi['motivo'] ?? 'Todos los indicadores están en verde.' }}
            </p>
        </section>

        <section aria-labelledby="indicadores">
            <h2 id="indicadores">Indicadores</h2>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Indicador</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Semáforo</th>
                        <th scope="col">Umbrales</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cmi['indicadores'] as $indicador)
                        <tr>
                            <th scope="row">{{ $indicador['nombre'] }}</th>
                            <td>{{ $indicador['valor'] }} {{ $indicador['valor'] === 1 ? 'día' : 'días' }}</td>
                            <td>@include('cmi._semaforo', ['semaforo' => $indicador['semaforo']])</td>
                            <td>amarillo desde {{ $indicador['amarillo'] }}, rojo desde {{ $indicador['rojo'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @else
        <p class="aviso" role="status">El proyecto está archivado: ya no tiene semáforo de salud.</p>
    @endif

    <section class="tarjeta" aria-labelledby="entregables">
        <h2 id="entregables">Entregables obligatorios de {{ $proyecto->fase_actual->etiqueta() }}</h2>

        @php($total = count($cmi['completos']) + count($cmi['pendientes']))
        @if ($total === 0)
            <p>Esta fase no tiene entregables obligatorios.</p>
        @else
            <p>
                <span class="barra" aria-hidden="true"><span style="width: {{ $cmi['porcentaje'] }}%"></span></span>
                {{ count($cmi['completos']) }} de {{ $total }} completos ({{ $cmi['porcentaje'] }} %)
            </p>

            <div class="rejilla">
                <div>
                    <h3>Pendientes</h3>
                    @forelse ($cmi['pendientes'] as $nombre)
                        @if ($loop->first)<ul>@endif
                        <li>{{ $nombre }}</li>
                        @if ($loop->last)</ul>@endif
                    @empty
                        <p>Ninguno.</p>
                    @endforelse
                </div>
                <div>
                    <h3>Completos</h3>
                    @forelse ($cmi['completos'] as $nombre)
                        @if ($loop->first)<ul>@endif
                        <li>{{ $nombre }}</li>
                        @if ($loop->last)</ul>@endif
                    @empty
                        <p>Ninguno todavía.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </section>
@endsection
