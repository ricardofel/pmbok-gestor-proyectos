@extends('layouts.app')

@section('titulo', 'Dar de alta a un usuario')

@section('contenido')
    <div class="tarjeta">
        <h1>Dar de alta a un usuario</h1>
        <p>Le enviaremos un enlace por correo para que elija su contraseña.</p>

        <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
            @csrf
            @include('usuarios._formulario', ['usuario' => null, 'puedeCambiarRol' => true])

            <div class="acciones">
                <button type="submit" class="boton">Dar de alta</button>
                <a href="{{ route('usuarios.index') }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
