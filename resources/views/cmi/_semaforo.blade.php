{{-- Semáforo con forma y texto: el color nunca va solo (spec 005, FR-004). --}}
<span class="semaforo semaforo--{{ $semaforo->value }}"><span aria-hidden="true">{{ match ($semaforo) { \App\Enums\Semaforo::Verde => '●', \App\Enums\Semaforo::Amarillo => '▲', \App\Enums\Semaforo::Rojo => '■' } }}</span> {{ $semaforo->etiqueta() }}</span>
