@extends('layouts.app')

@section('titulo', 'Cuadro de mando del portafolio')

@section('contenido')
    <h1>Cuadro de mando del portafolio</h1>

    @if ($cmi['totales']['proyectos'] === 0)
        <p class="tarjeta">Todavía no hay proyectos registrados.</p>
    @else
        <dl class="cifras">
            <div><dt>Proyectos</dt><dd>{{ $cmi['totales']['proyectos'] }}</dd></div>
            <div><dt>En curso</dt><dd>{{ $cmi['totales']['en_curso'] }}</dd></div>
            <div><dt>Esperando aprobación</dt><dd>{{ $cmi['totales']['pendiente_aprobacion'] }}</dd></div>
            <div><dt>Archivados</dt><dd>{{ $cmi['totales']['archivados'] }}</dd></div>
        </dl>

        <section class="tarjeta" aria-labelledby="alertas">
            <h2 id="alertas">Proyectos con alerta</h2>
            @forelse ($cmi['alertas'] as $alerta)
                @if ($loop->first)<ul>@endif
                <li>
                    <a href="{{ route('proyectos.cmi', $alerta['proyecto']) }}">{{ $alerta['proyecto']->nombre }}</a>
                    · @include('cmi._semaforo', ['semaforo' => $alerta['salud']])
                    · {{ $alerta['motivo'] }}
                    <span class="inactivo">({{ $alerta['gerente'] ?? 'Sin gerente' }}, {{ $alerta['proyecto']->fase_actual->etiqueta() }})</span>
                </li>
                @if ($loop->last)</ul>@endif
            @empty
                <p>Ningún proyecto tiene alertas.</p>
            @endforelse
        </section>

        <div class="rejilla">
            <section aria-labelledby="por-fase">
                <h2 id="por-fase">Proyectos por fase</h2>
                <p class="ayuda">Sin contar los archivados.</p>
                @include('cmi._barras', [
                    'columna' => 'Fase',
                    'filas' => array_map(fn (array $fila): array => ['etiqueta' => $fila['fase']->etiqueta(), 'valor' => $fila['proyectos']], $cmi['por_fase']),
                ])
            </section>

            <section aria-labelledby="por-salud">
                <h2 id="por-salud">Salud de los proyectos</h2>
                <p class="ayuda">Los archivados no tienen semáforo.</p>
                @include('cmi._barras', [
                    'columna' => 'Semáforo',
                    'filas' => array_map(fn (array $fila): array => ['etiqueta' => $fila['semaforo']->etiqueta(), 'valor' => $fila['proyectos'], 'semaforo' => $fila['semaforo']], $cmi['por_salud']),
                ])
            </section>
        </div>

        <section aria-labelledby="por-gerente">
            <h2 id="por-gerente">Proyectos por gerente</h2>
            <p class="ayuda">Incluye los archivados; solo los que siguen abiertos pueden estar en alerta.</p>
            @php($maximo = max([1, ...array_column($cmi['por_gerente'], 'proyectos')]))
            <table>
                <thead>
                    <tr>
                        <th scope="col">Gerente</th>
                        <th scope="col">Proyectos</th>
                        <th scope="col">En alerta</th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        </section>
    @endif
@endsection
