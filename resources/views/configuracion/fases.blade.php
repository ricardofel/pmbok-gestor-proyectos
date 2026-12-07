{{-- Entregables obligatorios de cada fase (spec 003) con la base visual (spec 017). --}}
<x-layout titulo="Entregables obligatorios por fase">
    <p class="mb-6 text-neutro-700">Los cambios se aplican a los proyectos que empiecen cada fase a partir de ahora; las fases ya empezadas conservan su lista.</p>

    <div class="space-y-6">
        @foreach ($fases as $fase)
            <section aria-labelledby="titulo-{{ $fase->value }}" class="rounded-tarjeta border border-neutro-200 bg-blanco p-5 shadow-tarjeta">
                <h2 id="titulo-{{ $fase->value }}" class="mb-3 text-lg font-semibold">{{ $fase->etiqueta() }}</h2>

                @if ($entregables[$fase->value] === [])
                    <p class="mb-4 text-neutro-600">Esta fase no tiene entregables obligatorios.</p>
                @else
                    <ul class="mb-4 divide-y divide-neutro-200">
                        @foreach ($entregables[$fase->value] as $entregable)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    {{ $entregable['nombre'] }}
                                    <span class="text-sm text-neutro-600">({{ collect($entregable['dominios'])->map(fn ($dominio) => \App\Enums\DominioDesempeno::from($dominio)->etiqueta())->join(', ') }})</span>
                                </span>
                                <form method="POST" action="{{ route('configuracion.fases.entregables.destroy', [$fase, $entregable['clave']]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-boton tipo="submit" variante="peligro" aria-label="Quitar {{ $entregable['nombre'] }} de {{ $fase->etiqueta() }}">Quitar</x-boton>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @php($conErrores = old('formulario') === $fase->value)
                <form method="POST" action="{{ route('configuracion.fases.entregables.store', $fase) }}" novalidate>
                    @csrf
                    <input type="hidden" name="formulario" value="{{ $fase->value }}">

                    {{-- Un formulario por fase: el error y el valor solo se muestran en el que se envió. --}}
                    <x-campo nombre="nombre" id="nombre-{{ $fase->value }}" etiqueta="Entregable nuevo" maxlength="120" requerido
                             :valor="$conErrores ? old('nombre') : ''" :error="$conErrores ? $errors->first('nombre') : ''" />

                    <fieldset class="mb-5">
                        <legend class="mb-2 text-sm font-medium text-neutro-800">Dominios de desempeño</legend>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($dominios as $dominio)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="dominios[]" value="{{ $dominio->value }}" class="size-4 accent-marca-600"
                                        @checked($conErrores && in_array($dominio->value, (array) old('dominios', []), true))>
                                    {{ $dominio->etiqueta() }}
                                </label>
                            @endforeach
                        </div>
                        @if ($conErrores && ($errors->has('dominios') || $errors->has('dominios.*')))
                            <x-mensaje tipo="error" class="mt-2">{{ $errors->first('dominios') ?: $errors->first('dominios.*') }}</x-mensaje>
                        @endif
                    </fieldset>

                    <x-boton tipo="submit">Añadir a {{ $fase->etiqueta() }}</x-boton>
                </form>
            </section>
        @endforeach
    </div>
</x-layout>
