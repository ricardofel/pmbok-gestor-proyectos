{{--
    Campo de formulario con etiqueta, ayuda y error por campo (spec 017).
    El id del control es campo-{nombre}, o el atributo id si se da (varios formularios en una página).
    Tipos: text, email, password, number, date, textarea, select (con :opciones="[valor => texto]").
    El error sale de $errors->first($nombre) o de la prop error. Los atributos extra van al control.
--}}
@props([
    'nombre',
    'etiqueta',
    'tipo' => 'text',
    'valor' => null,
    'opciones' => [],
    'vacio' => 'Elige una opción',
    'requerido' => false,
    'ayuda' => null,
    'error' => null,
])

@php
    $id = $attributes->get('id') ?? 'campo-'.\Illuminate\Support\Str::slug(str_replace(['[', ']', '.'], '-', $nombre));
    $claveError = str_replace(['[]', '[', ']'], ['', '.', ''], $nombre);
    $mensajeError = $error ?? (isset($errors) ? $errors->first($claveError) : null);
    $mensajeError = $mensajeError !== '' ? $mensajeError : null;
    $valorActual = $tipo === 'password' ? null : old($claveError, $valor);
    $describe = collect([$ayuda ? "{$id}-ayuda" : null, $mensajeError ? "{$id}-error" : null])->filter()->implode(' ');
    $clasesControl = 'block w-full rounded-control border bg-blanco px-3 py-2 text-base text-neutro-900 '
        .($mensajeError ? 'border-peligro-600' : 'border-neutro-400');
    $atributosControl = $attributes->merge(array_filter([
        'id' => $id,
        'name' => $nombre,
        'required' => $requerido ? true : null,
        'aria-invalid' => $mensajeError ? 'true' : null,
        'aria-describedby' => $describe !== '' ? $describe : null,
    ], fn ($v) => $v !== null))->class($clasesControl);
@endphp

<div class="mb-5 flex flex-col gap-1" data-componente="campo">
    <label for="{{ $id }}" class="text-sm font-medium text-neutro-800">
        {{ $etiqueta }}
        @if ($requerido)
            <span aria-hidden="true" class="text-peligro-700">*</span><span class="sr-only">(obligatorio)</span>
        @endif
    </label>

    @if ($tipo === 'textarea')
        <textarea rows="4" {{ $atributosControl }}>{{ $valorActual }}</textarea>
    @elseif ($tipo === 'select')
        <select {{ $atributosControl }}>
            @if ($vacio !== false)
                <option value="">{{ $vacio }}</option>
            @endif
            @foreach ($opciones as $valorOpcion => $textoOpcion)
                <option value="{{ $valorOpcion }}" @selected((string) $valorActual === (string) $valorOpcion)>{{ $textoOpcion }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $tipo }}" @if ($valorActual !== null) value="{{ $valorActual }}" @endif {{ $atributosControl }}>
    @endif

    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-sm text-neutro-600">{{ $ayuda }}</p>
    @endif

    @if ($mensajeError)
        <p id="{{ $id }}-error" class="flex items-start gap-1 text-sm font-medium text-peligro-700">
            <span aria-hidden="true">✕</span> {{ $mensajeError }}
        </p>
    @endif
</div>
