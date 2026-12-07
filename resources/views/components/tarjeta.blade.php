{{-- Tarjeta (spec 017): agrupa contenido con un título opcional y un pie opcional. --}}
@props(['titulo' => null])

<section data-componente="tarjeta" {{ $attributes->class(['rounded-tarjeta border border-neutro-200 bg-blanco shadow-tarjeta']) }}>
    @if ($titulo)
        <h2 class="border-b border-neutro-200 px-5 py-3 text-base font-semibold text-neutro-900">{{ $titulo }}</h2>
    @endif

    <div class="px-5 py-4">{{ $slot }}</div>

    @isset($pie)
        <div class="flex flex-wrap items-center gap-2 border-t border-neutro-200 bg-neutro-50 px-5 py-3">{{ $pie }}</div>
    @endisset
</section>
