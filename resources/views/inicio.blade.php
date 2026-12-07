@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <div class="tarjeta">
        <h1>Hola, {{ $usuario->nombre }}</h1>

        <p>
            @if ($usuario->rol)
                Tu rol es <strong>{{ $usuario->rol->etiqueta() }}</strong>.
            @else
                Entras en los proyectos donde formas parte del equipo.
            @endif
        </p>

        <ul>
            <li><a href="{{ route('proyectos.index') }}">Ver los proyectos</a></li>
            @can('viewAny', \App\Models\Usuario::class)
                <li><a href="{{ route('usuarios.index') }}">Gestionar los usuarios</a></li>
                <li><a href="{{ route('configuracion.fases') }}">Configurar los entregables obligatorios de cada fase</a></li>
                <li><a href="{{ route('auditoria.index') }}">Consultar la bitácora</a></li>
            @endcan
        </ul>
    </div>
@endsection
