{{-- Estado vacío (spec 017): explica que no hay datos y ofrece la siguiente acción (slot). --}}
@props([
    'titulo',
    'descripcion' => null,
])

<div data-componente="estado-vacio" {{ $attributes->class(['rounded-tarjeta border border-dashed border-neutro-300 bg-blanco px-6 py-10 text-center']) }}>
    <p class="text-base font-semibold text-neutro-900">{{ $titulo }}</p>
    @if ($descripcion)
        <p class="mt-1 text-sm text-neutro-600">{{ $descripcion }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4 flex justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
