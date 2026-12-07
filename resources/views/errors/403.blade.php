<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sin permiso · {{ config('app.name') }}</title>
    @include('partials.estilos')
</head>
<body>
    <main id="contenido" class="acceso">
        <div class="tarjeta">
            <h1>No tienes permiso para ver esta página</h1>
            <p>Si crees que deberías poder verla, habla con el gerente del proyecto o con el Superadmin.</p>
            <p><a href="{{ url('/') }}">Volver al inicio</a></p>
        </div>
    </main>
</body>
</html>
