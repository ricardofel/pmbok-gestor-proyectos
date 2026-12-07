{{--
    Página de estado (spec 001) con el layout y el tema de la base visual (spec 017).
    El layout no abre sesión, así que la página sigue sin fijar cookies.
--}}
<x-layout titulo="Estado del sistema" :sin-titulo="true">
    <x-slot:head>
        <meta name="robots" content="noindex">
    </x-slot:head>

    <div class="mx-auto max-w-lg py-8">
        <x-tarjeta>
            <h1 class="text-2xl font-semibold text-neutro-900">Estado del sistema</h1>
            <p class="mb-6 text-neutro-600">{{ config('app.name') }}</p>

            @if ($estado->funcionaTodo())
                <x-mensaje tipo="exito" class="mb-6">Todo funciona</x-mensaje>
            @else
                <x-mensaje tipo="aviso" class="mb-6">Servicio degradado</x-mensaje>
            @endif

            <dl class="mb-6 grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2">
                <dt class="font-semibold">Aplicación</dt>
                <dd><x-insignia tipo="exito"><span aria-hidden="true">✓&nbsp;</span>En funcionamiento</x-insignia></dd>

                <dt class="font-semibold">Base de datos</dt>
                @if ($estado->baseDeDatosDisponible)
                    <dd><x-insignia tipo="exito"><span aria-hidden="true">✓&nbsp;</span>Conectada</x-insignia></dd>
                @else
                    <dd><x-insignia tipo="peligro"><span aria-hidden="true">✗&nbsp;</span>No disponible</x-insignia></dd>
                @endif
            </dl>

            <p class="text-sm text-neutro-600">
                Comprobado el
                <time datetime="{{ $estado->comprobadoEn->toIso8601String() }}">{{ $estado->comprobadoEn->format('d/m/Y H:i:s') }}</time>.
                Recarga la página para comprobar de nuevo.
            </p>
        </x-tarjeta>
    </div>
</x-layout>
