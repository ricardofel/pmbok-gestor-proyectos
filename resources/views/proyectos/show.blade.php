@extends('layouts.app')

@section('titulo', $proyecto->nombre)

@section('contenido')
    <div class="acciones">
        <h1>{{ $proyecto->nombre }}</h1>
        @can('verCmi', $proyecto)
            <a class="boton boton--secundario" href="{{ route('proyectos.cmi', $proyecto) }}">Cuadro de mando</a>
        @endcan
        @can('administrar', $proyecto)
            <a class="boton boton--secundario" href="{{ route('proyectos.edit', $proyecto) }}">Editar nombre y gerente</a>
        @endcan
    </div>

    <div class="tarjeta">
        <dl>
            <dt>Gerente de proyecto</dt>
            <dd>{{ $gerente?->nombre ?? 'Sin asignar' }}</dd>

            <dt>Fase actual</dt>
            <dd>
                {{ $proyecto->fase_actual->etiqueta() }}
                @if ($proyecto->faseEnCurso()['fecha_inicio'])
                    (desde el {{ \App\Models\Proyecto::fechaLegible($proyecto->faseEnCurso()['fecha_inicio']) }})
                @endif
            </dd>

            <dt>Estado</dt>
            <dd>{{ $proyecto->estado->etiqueta() }}</dd>
        </dl>
    </div>

    @include('proyectos._fases')
    @include('proyectos._equipo')
@endsection
