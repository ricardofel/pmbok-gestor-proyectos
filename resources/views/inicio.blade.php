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

        @can('viewAny', \App\Models\Usuario::class)
            <ul>
                <li><a href="{{ route('usuarios.index') }}">Gestionar los usuarios</a></li>
                <li><a href="{{ route('auditoria.index') }}">Consultar la bitácora</a></li>
            </ul>
        @else
            <p>Pronto verás aquí tus proyectos.</p>
        @endcan
    </div>
@endsection
