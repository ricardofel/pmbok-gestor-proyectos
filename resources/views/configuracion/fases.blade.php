@extends('layouts.app')

@section('titulo', 'Entregables obligatorios por fase')

@section('contenido')
    <h1>Entregables obligatorios por fase</h1>
    <p>Los cambios se aplican a los proyectos que empiecen cada fase a partir de ahora; las fases ya empezadas conservan su lista.</p>

    @foreach ($fases as $fase)
        <section class="tarjeta" aria-labelledby="titulo-{{ $fase->value }}">
            <h2 id="titulo-{{ $fase->value }}">{{ $fase->etiqueta() }}</h2>

            @if ($entregables[$fase->value] === [])
                <p>Esta fase no tiene entregables obligatorios.</p>
            @else
                <ul>
                    @foreach ($entregables[$fase->value] as $entregable)
                        <li>
                            {{ $entregable['nombre'] }}
                            <span class="ayuda">({{ collect($entregable['dominios'])->map(fn ($dominio) => \App\Enums\DominioDesempeno::from($dominio)->etiqueta())->join(', ') }})</span>
                            <form method="POST" action="{{ route('configuracion.fases.entregables.destroy', [$fase, $entregable['clave']]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="boton boton--peligro" aria-label="Quitar {{ $entregable['nombre'] }} de {{ $fase->etiqueta() }}">Quitar</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            @php($conErrores = old('formulario') === $fase->value)
            <form method="POST" action="{{ route('configuracion.fases.entregables.store', $fase) }}" novalidate>
                @csrf
                <input type="hidden" name="formulario" value="{{ $fase->value }}">
                <div class="campo">
                    <label for="nombre-{{ $fase->value }}">Entregable nuevo</label>
                    <input id="nombre-{{ $fase->value }}" name="nombre" type="text" maxlength="120" required
                        value="{{ $conErrores ? old('nombre') : '' }}"
                        @if ($conErrores && $errors->has('nombre')) aria-invalid="true" aria-describedby="nombre-{{ $fase->value }}-error" @endif>
                    @if ($conErrores && $errors->has('nombre'))
                        <p class="error" id="nombre-{{ $fase->value }}-error">{{ $errors->first('nombre') }}</p>
                    @endif
                </div>
                <fieldset class="campo">
                    <legend>Dominios de desempeño</legend>
                    @foreach ($dominios as $dominio)
                        <label>
                            <input type="checkbox" name="dominios[]" value="{{ $dominio->value }}"
                                @checked($conErrores && in_array($dominio->value, (array) old('dominios', []), true))>
                            {{ $dominio->etiqueta() }}
                        </label>
                    @endforeach
                    @if ($conErrores && ($errors->has('dominios') || $errors->has('dominios.*')))
                        <p class="error" role="alert">{{ $errors->first('dominios') ?: $errors->first('dominios.*') }}</p>
                    @endif
                </fieldset>
                <button type="submit" class="boton">Añadir a {{ $fase->etiqueta() }}</button>
            </form>
        </section>
    @endforeach
@endsection
