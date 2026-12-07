{{-- Semáforo con forma y texto (spec 005, FR-004) usando el componente de la base visual (spec 017). --}}
@php
    $forma = match ($semaforo) {
        \App\Enums\Semaforo::Verde => '●',
        \App\Enums\Semaforo::Amarillo => '▲',
        \App\Enums\Semaforo::Rojo => '■',
    };
@endphp
<x-semaforo :estado="$semaforo->value" :etiqueta="$forma.' '.$semaforo->etiqueta()" />
