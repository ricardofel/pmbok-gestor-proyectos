@extends('layouts.invitado')

@section('titulo', 'Recuperar la contraseña')

@section('contenido')
    <h1>Recuperar la contraseña</h1>

    <p>Escribe el correo de tu cuenta y te enviaremos un enlace para elegir una contraseña nueva.</p>

    <form method="POST" action="{{ route('contrasena.enviar') }}" novalidate>
        @csrf

        <div class="campo">
            <label for="correo">Correo</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo') }}"
                autocomplete="username" required autofocus
                @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
            @error('correo')
                <p class="error" id="correo-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="acciones">
            <button type="submit" class="boton">Enviar el enlace</button>
            <a href="{{ route('sesion.crear') }}">Volver a iniciar sesión</a>
        </div>
    </form>
@endsection
