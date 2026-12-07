{{-- Mensaje de éxito, error, aviso o información (spec 017). Los errores se anuncian de inmediato. --}}
@props(['tipo' => 'info'])

@php
    $estilos = [
        'exito' => ['clases' => 'border-exito-300 bg-exito-50 text-exito-800', 'icono' => '✓', 'nombre' => 'Hecho'],
        'error' => ['clases' => 'border-peligro-300 bg-peligro-50 text-peligro-800', 'icono' => '✕', 'nombre' => 'Error'],
        'aviso' => ['clases' => 'border-aviso-300 bg-aviso-50 text-aviso-800', 'icono' => '!', 'nombre' => 'Atención'],
        'info' => ['clases' => 'border-info-300 bg-info-50 text-info-800', 'icono' => 'i', 'nombre' => 'Información'],
    ];
    $estilo = $estilos[$tipo] ?? $estilos['info'];
@endphp

<div role="{{ $tipo === 'error' ? 'alert' : 'status' }}" data-componente="mensaje"
     {{ $attributes->class(['flex items-start gap-3 rounded-control border px-4 py-3 text-sm', $estilo['clases']]) }}>
    <span aria-hidden="true" class="font-bold">{{ $estilo['icono'] }}</span>
    <p><span class="sr-only">{{ $estilo['nombre'] }}: </span>{{ $slot }}</p>
</div>
