{{-- Avisos comunes de las pantallas de la Ejecución y del Seguimiento (spec 007). --}}
@error('accion')
    <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
@enderror

@unless ($admiteCambios)
    <x-mensaje tipo="info" class="mb-4">
        @if ($proyecto->estaArchivado())
            El proyecto está archivado: esta pantalla es solo de consulta.
        @else
            El proyecto está en {{ $proyecto->fase_actual->etiqueta() }}. Lo de esta pantalla se registra en la Ejecución y en el Seguimiento y control; ahora es solo de consulta.
        @endif
    </x-mensaje>
@endunless
