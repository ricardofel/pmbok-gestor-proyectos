{{--
    Página de estado (spec 001). Estilos propios y mínimos en la página, sin CDN:
    el layout y el tema comunes llegan con la base visual (spec 017).
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Estado del sistema · {{ config('app.name') }}</title>
    <style>
        :root {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.5;
            color: #1f2937;
            background: #f3f4f6;
        }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; }
        main {
            width: min(32rem, 100% - 2rem);
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 0.75rem;
            padding: 2rem;
        }
        h1 { font-size: 1.5rem; margin: 0; }
        .aplicacion { margin: 0 0 1.5rem; color: #4b5563; }
        .resumen { margin: 0 0 1.5rem; padding: 0.75rem 1rem; border-radius: 0.5rem; font-weight: 600; }
        .resumen--bien { background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; }
        .resumen--mal { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }
        dl { display: grid; grid-template-columns: max-content 1fr; gap: 0.5rem 1.5rem; margin: 0 0 1.5rem; }
        dt { font-weight: 600; }
        dd { margin: 0; }
        .bien { color: #065f46; }
        .mal { color: #991b1b; }
        footer { font-size: 0.875rem; color: #4b5563; }
    </style>
</head>
<body>
<main>
    <h1>Estado del sistema</h1>
    <p class="aplicacion">{{ config('app.name') }}</p>

    @if ($estado->funcionaTodo())
        <p class="resumen resumen--bien" role="status">Todo funciona</p>
    @else
        <p class="resumen resumen--mal" role="status">Servicio degradado</p>
    @endif

    <dl>
        <dt>Aplicación</dt>
        <dd class="bien"><span aria-hidden="true">✓</span> En funcionamiento</dd>

        <dt>Base de datos</dt>
        @if ($estado->baseDeDatosDisponible)
            <dd class="bien"><span aria-hidden="true">✓</span> Conectada</dd>
        @else
            <dd class="mal"><span aria-hidden="true">✗</span> No disponible</dd>
        @endif
    </dl>

    <footer>
        Comprobado el
        <time datetime="{{ $estado->comprobadoEn->toIso8601String() }}">{{ $estado->comprobadoEn->format('d/m/Y H:i:s') }}</time>.
        Recarga la página para comprobar de nuevo.
    </footer>
</main>
</body>
</html>
