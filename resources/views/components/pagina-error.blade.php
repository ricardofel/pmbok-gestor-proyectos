{{-- Página de error del tema (spec 017): código, título, explicación y vuelta al inicio. --}}
@props([
    'codigo',
    'titulo',
])

<x-layout :titulo="$titulo" :sin-titulo="true">
    <div class="mx-auto max-w-xl py-12 text-center">
        <p class="text-sm font-semibold tracking-wide text-marca-700">Error {{ $codigo }}</p>
        <h1 class="mt-2 text-3xl font-semibold text-neutro-900">{{ $titulo }}</h1>
        <p class="mt-4 text-neutro-700">{{ $slot }}</p>
        <div class="mt-8">
            <x-boton :href="url('/')">Volver al inicio</x-boton>
        </div>
    </div>
</x-layout>
