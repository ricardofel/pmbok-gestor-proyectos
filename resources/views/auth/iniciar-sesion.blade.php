@extends('layouts.invitado')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h1>Iniciar sesión</h1>

    <form method="POST" action="{{ route('sesion.guardar') }}" novalidate>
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

        <div class="campo">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p class="error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="acciones">
            <button type="submit" class="boton">Entrar</button>
            <a href="{{ route('contrasena.solicitar') }}">¿Olvidaste tu contraseña?</a>
        </div>
    </form>
@endsection
