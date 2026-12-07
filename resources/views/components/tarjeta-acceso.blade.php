{{-- Tarjeta centrada de las pantallas sin sesión (spec 017): inicio de sesión y contraseñas. --}}
@props(['titulo'])

<x-layout :titulo="$titulo" :sin-titulo="true">
    <div class="mx-auto max-w-md py-8">
        <x-tarjeta>
            <h1 class="mb-4 text-2xl font-semibold text-neutro-900">{{ $titulo }}</h1>
            {{ $slot }}
        </x-tarjeta>
    </div>
</x-layout>
