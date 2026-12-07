<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ config('app.name') }}</title>
    @include('partials.estilos')
</head>
<body>
    <main id="contenido" class="acceso">
        <div class="tarjeta">
            <p class="ayuda">{{ config('app.name') }}</p>

            @if (session('aviso'))
                <p class="aviso" role="status">{{ session('aviso') }}</p>
            @endif

            @yield('contenido')
        </div>
    </main>
</body>
</html>
