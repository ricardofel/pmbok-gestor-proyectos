<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demasiadas peticiones · {{ config('app.name') }}</title>
    @include('partials.estilos')
</head>
<body>
    <main id="contenido" class="acceso">
        <div class="tarjeta">
            <h1>Demasiadas peticiones seguidas</h1>
            <p>Espera un minuto y vuelve a intentarlo.</p>
            <p><a href="{{ url('/') }}">Volver al inicio</a></p>
        </div>
    </main>
</body>
</html>
