@extends('layouts.invitado')

@section('titulo', 'Elegir la contraseña')

@section('contenido')
    <h1>Elegir la contraseña</h1>

    <form method="POST" action="{{ route('contrasena.actualizar') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="campo">
            <label for="correo">Correo</label>
            <input id="correo" name="correo" type="email" value="{{ old('correo', $correo) }}"
                autocomplete="username" required
                @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
            @error('correo')
                <p class="error" id="correo-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="campo">
            <label for="password">Contraseña nueva</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required autofocus
                aria-describedby="password-ayuda @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror>
            <p class="ayuda" id="password-ayuda">Al menos 8 caracteres.</p>
            @error('password')
                <p class="error" id="password-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="campo">
            <label for="password_confirmation">Repite la contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="boton">Guardar la contraseña</button>
    </form>
@endsection
