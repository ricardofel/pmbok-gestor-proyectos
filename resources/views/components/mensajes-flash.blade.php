{{--
    Zona de mensajes (spec 017). Convención: redirect()->with('exito'|'error'|'aviso'|'info', 'Texto').
    Con errores de validación añade un aviso general; cada error se ve junto a su campo (x-campo).
--}}
@php
    $sesion = request()->hasSession() ? request()->session() : null;
    $hayErrores = isset($errors) && $errors->any();
@endphp

@if ($sesion || $hayErrores)
    <div class="mb-6 space-y-3 empty:hidden">
        @if ($sesion)
            @foreach (['exito', 'info', 'aviso', 'error'] as $tipo)
                @if (is_string($sesion->get($tipo)) && $sesion->get($tipo) !== '')
                    <x-mensaje :tipo="$tipo">{{ $sesion->get($tipo) }}</x-mensaje>
                @endif
            @endforeach
        @endif

        @if ($hayErrores)
            <x-mensaje tipo="error">Revisa los campos marcados: hay datos que corregir.</x-mensaje>
        @endif
    </div>
@endif
