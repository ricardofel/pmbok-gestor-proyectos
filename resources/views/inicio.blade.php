{{-- Inicio tras iniciar sesión (spec 002) con la base visual (spec 017). --}}
<x-layout titulo="Inicio" :sin-titulo="true">
    <x-tarjeta>
        <h1 class="mb-2 text-2xl font-semibold text-neutro-900">Hola, {{ $usuario->nombre }}</h1>

        <p class="mb-4 text-neutro-700">
            @if ($usuario->rol)
                Tu rol es <strong>{{ $usuario->rol->etiqueta() }}</strong>.
            @else
                Entras en los proyectos donde formas parte del equipo.
            @endif
        </p>

        <ul class="list-inside list-disc space-y-1 text-marca-700">
            <li><a class="underline underline-offset-2" href="{{ route('proyectos.index') }}">Ver los proyectos</a></li>
            @can('viewAny', \App\Models\Usuario::class)
                <li><a class="underline underline-offset-2" href="{{ route('usuarios.index') }}">Gestionar los usuarios</a></li>
                <li><a class="underline underline-offset-2" href="{{ route('configuracion.fases') }}">Configurar los entregables obligatorios de cada fase</a></li>
                <li><a class="underline underline-offset-2" href="{{ route('auditoria.index') }}">Consultar la bitácora</a></li>
            @endcan
        </ul>
    </x-tarjeta>
</x-layout>
