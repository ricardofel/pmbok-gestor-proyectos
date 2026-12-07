{{-- Tablero Kanban de tareas con horas y costo real (spec 007, CU-19 y CU-20). Se mueve con botones. --}}
@php
    $estados = collect(\App\Enums\EstadoTarea::cases())->mapWithKeys(fn ($estado) => [$estado->value => $estado->etiqueta()])->all();
    $importe = fn (float $valor): string => number_format($valor, 2, ',', '.');
@endphp

<section aria-labelledby="titulo-tareas" class="mb-8">
    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="titulo-tareas" class="text-lg font-semibold">Tareas</h2>
        <p class="text-sm text-neutro-700">Costo real del proyecto: <strong>{{ $importe($tablero['costo_real']) }}</strong></p>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach (\App\Enums\EstadoTarea::cases() as $estado)
            <x-tarjeta :titulo="$estado->etiqueta().' ('.count($tablero['columnas'][$estado->value]).')'">
                @forelse ($tablero['columnas'][$estado->value] as $tarea)
                    @php($esEsta = old('_tarea') === $tarea->id)
                    <article class="mb-3 rounded-control border border-neutro-200 p-3" aria-labelledby="tarea-{{ $tarea->id }}">
                        <h3 id="tarea-{{ $tarea->id }}" class="font-semibold">{{ $tarea->titulo }}</h3>
                        <p class="text-sm text-neutro-700">Responsable: {{ $tablero['nombres'][$tarea->responsable_id] ?? 'Sin asignar' }}</p>
                        @if ($tarea->fecha_inicio || $tarea->fecha_fin)
                            <p class="text-sm text-neutro-700">Del {{ $tarea->fecha_inicio?->format('d/m/Y') ?? '—' }} al {{ $tarea->fecha_fin?->format('d/m/Y') ?? '—' }}</p>
                        @endif
                        <div class="mt-2 flex items-center gap-2 text-sm">
                            <label for="barra-{{ $tarea->id }}">Avance</label>
                            <progress id="barra-{{ $tarea->id }}" max="100" value="{{ $tarea->avance }}" class="h-2 flex-1">{{ $tarea->avance }} %</progress>
                            <span>{{ $tarea->avance }} %</span>
                        </div>
                        <p class="mt-1 text-sm text-neutro-700">
                            {{ $importe($tablero['horas'][$tarea->id] ?? 0.0) }} h · costo {{ $importe($tablero['costos'][$tarea->id] ?? 0.0) }}
                        </p>

                        @if ($puedeEditar)
                            <details class="mt-2" @if ($esEsta && $errors->hasAny(['estado', 'avance'])) open @endif>
                                <summary class="cursor-pointer text-sm font-medium text-marca-700">Mover o actualizar el avance</summary>
                                <form method="POST" action="{{ route('proyectos.tareas.mover', [$proyecto, $tarea]) }}" class="mt-2" novalidate>
                                    @csrf
                                    <input type="hidden" name="_tarea" value="{{ $tarea->id }}">
                                    <x-campo nombre="estado" etiqueta="Columna" tipo="select" :vacio="false" id="estado-{{ $tarea->id }}"
                                             :valor="$tarea->estado->value" :opciones="$estados" :error="$esEsta ? null : ''" />
                                    <x-campo nombre="avance" etiqueta="Avance (%)" tipo="number" min="0" max="100" id="avance-{{ $tarea->id }}"
                                             :valor="$tarea->avance" :error="$esEsta ? null : ''"
                                             ayuda="Solo cuenta en «En curso»: «Hecha» es 100 % y «Por hacer», 0 %." />
                                    <x-boton tipo="submit" variante="secundario">Guardar</x-boton>
                                </form>
                            </details>

                            <details class="mt-2" @if ($esEsta && $errors->hasAny(['fecha', 'horas', 'costo'])) open @endif>
                                <summary class="cursor-pointer text-sm font-medium text-marca-700">Registrar horas</summary>
                                <form method="POST" action="{{ route('proyectos.tareas.horas', [$proyecto, $tarea]) }}" class="mt-2" novalidate>
                                    @csrf
                                    <input type="hidden" name="_tarea" value="{{ $tarea->id }}">
                                    <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" requerido id="fecha-{{ $tarea->id }}"
                                             :valor="now()->toDateString()" max="{{ now()->toDateString() }}" :error="$esEsta ? null : ''" />
                                    <x-campo nombre="horas" etiqueta="Horas" tipo="number" requerido step="0.25" min="0.25" max="24" id="horas-{{ $tarea->id }}"
                                             :error="$esEsta ? null : ''" />
                                    <x-campo nombre="costo" etiqueta="Costo real" tipo="number" requerido step="0.01" min="0" id="costo-{{ $tarea->id }}"
                                             :error="$esEsta ? null : ''" />
                                    <x-boton tipo="submit" variante="secundario">Registrar</x-boton>
                                </form>
                            </details>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-neutro-600">No hay tareas en esta columna.</p>
                @endforelse
            </x-tarjeta>
        @endforeach
    </div>

    @if ($puedeEditar)
        <x-tarjeta titulo="Nueva tarea" class="mt-4">
            <form method="POST" action="{{ route('proyectos.tareas.store', $proyecto) }}" novalidate class="grid gap-x-4 md:grid-cols-2">
                @csrf
                <x-campo nombre="titulo" etiqueta="Título" requerido maxlength="200" />
                <x-campo nombre="responsable_id" etiqueta="Responsable" tipo="select" vacio="Sin asignar"
                         :opciones="$responsables->pluck('nombre', 'id')->all()" />
                <x-campo nombre="fecha_inicio" etiqueta="Fecha de inicio" tipo="date" />
                <x-campo nombre="fecha_fin" etiqueta="Fecha de fin" tipo="date" />
                <div class="md:col-span-2">
                    <x-boton tipo="submit">Crear tarea</x-boton>
                </div>
            </form>
        </x-tarjeta>
    @endif
</section>
