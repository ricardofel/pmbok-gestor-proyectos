{{-- Valores anterior o nuevo de un registro de la bitácora: $valores (array o nulo). --}}
@if (empty($valores))
    <span class="text-neutro-500">—</span>
@else
    <ul class="space-y-1 text-sm">
        @foreach ($valores as $campo => $valor)
            <li>
                {{ $campo }}:
                @if ($campo === 'rol')
                    {{ \App\Enums\Rol::tryFrom((string) $valor)?->etiqueta() ?? \App\Enums\RolProyecto::tryFrom((string) $valor)?->etiqueta() ?? 'Sin rol global' }}
                @elseif (in_array($campo, ['fase', 'fase_actual'], true) && is_string($valor))
                    {{ \App\Enums\Fase::tryFrom($valor)?->etiqueta() ?? $valor }}
                @elseif ($campo === 'estado' && is_string($valor))
                    {{ \App\Enums\EstadoProyecto::tryFrom($valor)?->etiqueta() ?? $valor }}
                @elseif ($campo === 'entregables' && is_array($valor))
                    {{ $valor === [] ? 'ninguno' : implode(', ', $valor) }}
                @elseif (is_bool($valor))
                    {{ $valor ? 'sí' : 'no' }}
                @elseif (is_null($valor))
                    <em>vacío</em>
                @elseif (is_array($valor))
                    {{ json_encode($valor, JSON_UNESCAPED_UNICODE) }}
                @else
                    {{ $valor }}
                @endif
            </li>
        @endforeach
    </ul>
@endif
