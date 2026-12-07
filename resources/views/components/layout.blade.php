{{--
    Layout común de la aplicación (spec 017). Uso y props en specs/017-base-visual/contracts/componentes.md.

    No abre la sesión: el usuario solo se muestra si ya está autenticado en esta petición
    (auth()->hasUser()), así que páginas sin sesión como /estado siguen sin fijar cookies.
--}}
@props([
    'titulo',
    'migas' => [],
    'sinTitulo' => false,
])

@php
    $usuario = auth()->hasUser() ? auth()->user() : null;
    $hayRecursos = \Illuminate\Support\Facades\Vite::isRunningHot()
        || \Illuminate\Support\Facades\Vite::manifestHash() !== null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · {{ config('app.name') }}</title>
    @if ($hayRecursos)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    {{ $head ?? '' }}
</head>
<body class="min-h-screen bg-neutro-50 font-sans text-neutro-900 antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-control focus:bg-blanco focus:px-4 focus:py-2 focus:font-semibold focus:text-marca-700 focus:shadow-tarjeta">
        Saltar al contenido
    </a>

    <header class="border-b border-neutro-200 bg-blanco">
        <div class="mx-auto flex max-w-contenido flex-wrap items-center gap-x-8 gap-y-2 px-6 py-3">
            <a href="{{ url('/') }}" class="text-lg font-semibold text-marca-700 hover:text-marca-800">
                {{ config('app.name') }}
            </a>

            @if ($usuario)
                <x-navegacion :usuario="$usuario" />

                <div class="ml-auto flex items-center gap-4 text-sm">
                    <span class="text-neutro-600">{{ $usuario->getAttribute('nombre') }}</span>
                    <form method="POST" action="{{ route('sesion.cerrar') }}">
                        @csrf
                        <x-boton tipo="submit" variante="enlace">Cerrar sesión</x-boton>
                    </form>
                </div>
            @endif
        </div>
    </header>

    <div class="mx-auto max-w-contenido px-6 py-6">
        @if ($migas !== [])
            <x-migas :migas="$migas" />
        @endif

        <x-mensajes-flash />

        <main id="contenido" tabindex="-1" class="focus:outline-none">
            @unless ($sinTitulo)
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <h1 class="text-2xl font-semibold text-neutro-900">{{ $titulo }}</h1>
                    @isset($acciones)
                        <div class="flex flex-wrap items-center gap-2">{{ $acciones }}</div>
                    @endisset
                </div>
            @endunless

            {{ $slot }}
        </main>
    </div>
</body>
</html>
