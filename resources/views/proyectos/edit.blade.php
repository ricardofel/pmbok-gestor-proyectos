@extends('layouts.app')

@section('titulo', 'Editar '.$proyecto->nombre)

@section('contenido')
    <div class="tarjeta">
        <h1>Editar «{{ $proyecto->nombre }}»</h1>

        <form method="POST" action="{{ route('proyectos.update', $proyecto) }}" novalidate>
            @csrf
            @method('PUT')
            @include('proyectos._formulario')

            <div class="acciones">
                <button type="submit" class="boton">Guardar</button>
                <a href="{{ route('proyectos.show', $proyecto) }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
