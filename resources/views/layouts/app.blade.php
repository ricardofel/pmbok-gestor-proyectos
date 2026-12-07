<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ config('app.name') }}</title>
    @include('partials.estilos')
</head>
<body>
    <a class="saltar" href="#contenido">Saltar al contenido</a>

    <header class="cabecera">
        <a class="marca" href="{{ route('inicio') }}">{{ config('app.name') }}</a>

        <nav aria-label="Principal">
            <ul>
                <li><a href="{{ route('inicio') }}" @if (request()->routeIs('inicio')) aria-current="page" @endif>Inicio</a></li>
                <li><a href="{{ route('proyectos.index') }}" @if (request()->routeIs('proyectos.*')) aria-current="page" @endif>Proyectos</a></li>
                @can('ver-cmi-portafolio')
                    <li><a href="{{ route('cmi.portafolio') }}" @if (request()->routeIs('cmi.*')) aria-current="page" @endif>Cuadro de mando</a></li>
                @endcan
                @can('configurar-fases')
                    <li><a href="{{ route('configuracion.fases') }}" @if (request()->routeIs('configuracion.*')) aria-current="page" @endif>Fases</a></li>
                @endcan
                @can('viewAny', \App\Models\Usuario::class)
                    <li><a href="{{ route('usuarios.index') }}" @if (request()->routeIs('usuarios.*')) aria-current="page" @endif>Usuarios</a></li>
                @endcan
                @can('viewAny', \App\Models\RegistroAuditoria::class)
                    <li><a href="{{ route('auditoria.index') }}" @if (request()->routeIs('auditoria.*')) aria-current="page" @endif>Bitácora</a></li>
                @endcan
            </ul>
        </nav>

        <form class="sesion" method="POST" action="{{ route('sesion.cerrar') }}">
            @csrf
            <span>{{ auth()->user()?->nombre }}</span>
            <button type="submit" class="boton boton--secundario">Cerrar sesión</button>
        </form>
    </header>

    <main id="contenido" class="contenido">
        @if (session('aviso'))
            <p class="aviso" role="status">{{ session('aviso') }}</p>
        @endif

        @yield('contenido')
    </main>
</body>
</html>
