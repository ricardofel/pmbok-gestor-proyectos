{{-- Tabla de datos (spec 017). El slot son las filas <tr>; se desplaza en horizontal si no cabe. --}}
@props([
    'titulo',
    'columnas' => [],
])

<div data-componente="tabla" {{ $attributes->class(['overflow-x-auto rounded-tarjeta border border-neutro-200 bg-blanco shadow-tarjeta']) }}>
    <table class="w-full border-collapse text-left text-sm [&_tbody_th]:border-t [&_tbody_th]:border-neutro-200 [&_tbody_th]:px-4 [&_tbody_th]:py-3 [&_tbody_th]:font-medium [&_td]:border-t [&_td]:border-neutro-200 [&_td]:px-4 [&_td]:py-3">
        <caption class="px-4 py-3 text-left text-base font-semibold text-neutro-900">
            {{ $titulo }}
        </caption>
        <thead class="bg-neutro-100 text-neutro-700">
            <tr>
                @foreach ($columnas as $columna)
                    <th scope="col" class="px-4 py-2 font-semibold">{{ $columna }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
