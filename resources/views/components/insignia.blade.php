{{-- Insignia de estado (spec 017). Tipos: neutro, info, exito, aviso, peligro. --}}
@props(['tipo' => 'neutro'])

@php
    $tipos = [
        'neutro' => 'bg-neutro-100 text-neutro-800 border-neutro-300',
        'info' => 'bg-info-100 text-info-800 border-info-300',
        'exito' => 'bg-exito-100 text-exito-800 border-exito-300',
        'aviso' => 'bg-aviso-100 text-aviso-800 border-aviso-300',
        'peligro' => 'bg-peligro-100 text-peligro-800 border-peligro-300',
    ];
@endphp

<span data-componente="insignia" {{ $attributes->class(['inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold', $tipos[$tipo] ?? $tipos['neutro']]) }}>{{ $slot }}</span>
