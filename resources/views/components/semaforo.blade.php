{{-- Semáforo (spec 017): verde, amarillo o rojo, siempre con texto además del color. --}}
@props([
    'estado' => 'verde',
    'etiqueta' => null,
])

@php
    $estados = [
        'verde' => ['punto' => 'bg-exito-600', 'texto' => 'En meta'],
        'amarillo' => ['punto' => 'bg-aviso-600', 'texto' => 'En riesgo'],
        'rojo' => ['punto' => 'bg-peligro-600', 'texto' => 'Fuera de meta'],
    ];
    $actual = $estados[$estado] ?? $estados['verde'];
@endphp

<span data-componente="semaforo" data-estado="{{ $estado }}" {{ $attributes->class(['inline-flex items-center gap-2 text-sm font-medium text-neutro-800']) }}>
    <span aria-hidden="true" class="inline-block size-3 rounded-full ring-2 ring-blanco {{ $actual['punto'] }}"></span>
    {{ $etiqueta ?? $actual['texto'] }}
</span>
