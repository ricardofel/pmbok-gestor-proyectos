{{-- Botón o enlace con aspecto de botón (spec 017). Variantes: primario, secundario, peligro, enlace. --}}
@props([
    'variante' => 'primario',
    'tipo' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-control text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60';
    $variantes = [
        'primario' => 'bg-marca-600 px-4 py-2 text-blanco hover:bg-marca-700',
        'secundario' => 'border border-neutro-300 bg-blanco px-4 py-2 text-neutro-800 hover:bg-neutro-100',
        'peligro' => 'bg-peligro-600 px-4 py-2 text-blanco hover:bg-peligro-700',
        'enlace' => 'px-1 py-1 text-marca-700 underline underline-offset-2 hover:text-marca-800',
    ];
    $clases = $base.' '.($variantes[$variante] ?? $variantes['primario']);
@endphp

@if ($href)
    <a href="{{ $href }}" data-componente="boton" {{ $attributes->class($clases) }}>{{ $slot }}</a>
@else
    <button type="{{ $tipo }}" data-componente="boton" {{ $attributes->class($clases) }}>{{ $slot }}</button>
@endif
