@extends('layouts.app')

@section('titulo', 'Registrar proyecto')

@section('contenido')
    <div class="tarjeta">
        <h1>Registrar proyecto</h1>
        <p>El proyecto empieza en la fase Inicio con los entregables obligatorios configurados para esa fase.</p>

        <form method="POST" action="{{ route('proyectos.store') }}" novalidate>
            @csrf
            @include('proyectos._formulario', ['proyecto' => null])

            <div class="acciones">
                <button type="submit" class="boton">Registrar</button>
                <a href="{{ route('proyectos.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
