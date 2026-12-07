{{-- Valores anterior o nuevo de un registro de la bitácora: $valores (array o nulo). --}}
@if (empty($valores))
    <span class="ayuda">—</span>
@else
    <ul>
        @foreach ($valores as $campo => $valor)
            <li>
                {{ $campo }}:
                @if ($campo === 'rol')
                    {{ \App\Enums\Rol::tryFrom((string) $valor)?->etiqueta() ?? 'Sin rol global' }}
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
