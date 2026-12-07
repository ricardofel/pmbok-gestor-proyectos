{{--
    Diálogo de confirmación modal con <dialog> nativo (spec 017, research R4).
    Se abre con: <x-boton command="show-modal" commandfor="{id}">…</x-boton>
    El navegador da el foco, Escape, el fondo inerte y la vuelta del foco. Cancelar tiene el foco
    inicial (opción segura); Confirmar envía la acción con su método y el token CSRF.
--}}
@props([
    'id',
    'titulo',
    'accion',
    'metodo' => 'POST',
    'textoConfirmar' => 'Confirmar',
    'variante' => 'peligro',
])

@php
    $metodo = strtoupper($metodo);
    $metodoFormulario = $metodo === 'GET' ? 'GET' : 'POST';
@endphp

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-titulo"
        {{ $attributes->class(['m-auto w-full max-w-md rounded-tarjeta border border-neutro-200 bg-blanco p-0 text-neutro-900 shadow-tarjeta']) }}>
    <form method="{{ $metodoFormulario }}" action="{{ $accion }}" class="flex flex-col gap-4 p-6">
        @if ($metodoFormulario === 'POST')
            @csrf
            @if ($metodo !== 'POST')
                @method($metodo)
            @endif
        @endif

        <h1 id="{{ $id }}-titulo" class="text-lg font-semibold">{{ $titulo }}</h1>
        <div class="text-sm text-neutro-700">{{ $slot }}</div>

        <div class="flex flex-wrap justify-end gap-2">
            <x-boton variante="secundario" commandfor="{{ $id }}" command="close" autofocus>Cancelar</x-boton>
            <x-boton tipo="submit" :variante="$variante">{{ $textoConfirmar }}</x-boton>
        </div>
    </form>
</dialog>
