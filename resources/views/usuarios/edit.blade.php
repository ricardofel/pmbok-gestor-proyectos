@extends('layouts.app')

@section('titulo', 'Editar a '.$usuario->nombre)

@section('contenido')
    <div class="tarjeta">
        <h1>Editar a {{ $usuario->nombre }}</h1>

        <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
            @csrf
            @method('PUT')
            @include('usuarios._formulario')

            <div class="acciones">
                <button type="submit" class="boton">Guardar los cambios</button>
                <a href="{{ route('usuarios.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
