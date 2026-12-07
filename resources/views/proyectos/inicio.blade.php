{{-- Fase de Inicio: acta de constitución, aprobación del sponsor e interesados (spec 004, CU-13 a CU-15). --}}
<x-layout titulo="Inicio · {{ $proyecto->nombre }}" :migas="[
    ['texto' => 'Proyectos', 'url' => route('proyectos.index')],
    ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)],
    ['texto' => 'Inicio'],
]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="route('proyectos.show', $proyecto)">Volver al proyecto</x-boton>
    </x-slot:acciones>

    @error('acta')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('interesados')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror

    {{-- Acta de constitución --}}
    <x-tarjeta titulo="Acta de constitución" class="mb-6">
        @if ($acta === null)
            <x-estado-vacio titulo="El acta de constitución aún no ha sido redactada."
                descripcion="Define el objetivo, justificación, alcance preliminar, fechas y presupuesto para someterla a aprobación del Aprobador." />
        @else
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <x-insignia :tipo="$acta['aprobada'] ? 'exito' : 'aviso'">
                    {{ $acta['aprobada'] ? 'Aprobada' : 'Pendiente de aprobación' }}
                </x-insignia>
                @if ($acta['aprobada'] && $acta['aprobacion'])
                    <span class="text-sm text-neutro-700">
                        Aprobada por {{ $aprobadorActa?->nombre ?? 'Aprobador' }} el
                        {{ \App\Models\Proyecto::fechaLegible($acta['aprobacion']['fecha']) }}:
                        «{{ $acta['aprobacion']['comentario'] }}»
                    </span>
                @endif
            </div>

            <dl class="mb-6 grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
                <dt class="font-semibold">Objetivo</dt>
                <dd>{{ $acta['objetivo'] }}</dd>
                <dt class="font-semibold">Justificación</dt>
                <dd>{{ $acta['justificacion'] }}</dd>
                <dt class="font-semibold">Alcance de alto nivel</dt>
                <dd>{{ $acta['alcance_alto_nivel'] }}</dd>
                <dt class="font-semibold">Presupuesto preliminar</dt>
                <dd>${{ number_format((float) $acta['presupuesto_preliminar'], 2) }}</dd>
                <dt class="font-semibold">Fechas preliminares</dt>
                <dd>{{ $acta['fecha_inicio'] }} al {{ $acta['fecha_fin'] }}</dd>
                <dt class="font-semibold">Supuestos</dt>
                <dd>{{ $acta['supuestos'] }}</dd>
                <dt class="font-semibold">Restricciones</dt>
                <dd>{{ $acta['restricciones'] }}</dd>
            </dl>
        @endif

        @if ($editable)
            @can('update', $proyecto)
                <h3 class="mt-4 mb-3 text-base font-semibold">{{ $acta === null ? 'Elaborar acta de constitución' : 'Actualizar acta de constitución' }}</h3>
                <form method="POST" action="{{ route('proyectos.inicio.acta.guardar', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <x-campo nombre="objetivo" id="acta-objetivo" etiqueta="Objetivo" tipo="textarea" rows="3" :valor="$acta['objetivo'] ?? ''" requerido class="sm:col-span-2" />
                    <x-campo nombre="justificacion" id="acta-justificacion" etiqueta="Justificación" tipo="textarea" rows="3" :valor="$acta['justificacion'] ?? ''" requerido />
                    <x-campo nombre="alcance_alto_nivel" id="acta-alcance" etiqueta="Alcance de alto nivel" tipo="textarea" rows="3" :valor="$acta['alcance_alto_nivel'] ?? ''" requerido />
                    <x-campo nombre="presupuesto_preliminar" id="acta-presupuesto" etiqueta="Presupuesto preliminar" tipo="number" step="0.01" min="0.01" :valor="$acta['presupuesto_preliminar'] ?? ''" requerido />
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <x-campo nombre="fecha_inicio" id="acta-inicio" etiqueta="Fecha de inicio" tipo="date" :valor="$acta['fecha_inicio'] ?? ''" requerido />
                        <x-campo nombre="fecha_fin" id="acta-fin" etiqueta="Fecha de fin" tipo="date" :valor="$acta['fecha_fin'] ?? ''" requerido />
                    </div>
                    <x-campo nombre="supuestos" id="acta-supuestos" etiqueta="Supuestos" tipo="textarea" rows="2" :valor="$acta['supuestos'] ?? ''" requerido />
                    <x-campo nombre="restricciones" id="acta-restricciones" etiqueta="Restricciones" tipo="textarea" rows="2" :valor="$acta['restricciones'] ?? ''" requerido />
                    <div class="sm:col-span-2">
                        <x-boton tipo="submit">Guardar acta de constitución</x-boton>
                    </div>
                </form>
            @endcan

            @if ($acta !== null && ! $acta['aprobada'])
                @can('aprobar', $proyecto)
                    <div class="mt-6 border-t border-neutro-200 pt-4">
                        <h3 class="mb-3 text-base font-semibold">Aprobación del acta por el Aprobador</h3>
                        <form method="POST" action="{{ route('proyectos.inicio.acta.aprobar', $proyecto) }}" novalidate>
                            @csrf
                            <x-campo nombre="comentario" id="acta-comentario-aprobacion" etiqueta="Comentario de aprobación" tipo="textarea" rows="2" requerido />
                            <x-boton tipo="submit">Aprobar acta de constitución</x-boton>
                        </form>
                    </div>
                @endcan
            @endif
        @endif
    </x-tarjeta>

    {{-- Registro de interesados y matriz poder / interés --}}
    <x-tarjeta titulo="Registro de interesados" class="mb-6">
        @if ($interesados === [])
            <x-estado-vacio titulo="Todavía no hay interesados registrados."
                descripcion="Registra al sponsor y a los interesados clave con su nivel de poder e interés." />
        @else
            <x-tabla titulo="Interesados del proyecto" :columnas="['Nombre', 'Rol', 'Poder', 'Interés', 'Estrategia', 'Acciones']" class="mb-6">
                @foreach ($interesados as $interesado)
                    <tr>
                        <td>{{ $interesado['nombre'] }}</td>
                        <td>
                            {{ $interesado['rol'] }}
                            @if (strcasecmp($interesado['rol'], 'Sponsor') === 0)
                                <x-insignia tipo="info">Sponsor</x-insignia>
                            @endif
                        </td>
                        <td>{{ \App\Enums\Nivel::from($interesado['poder'])->etiqueta() }}</td>
                        <td>{{ \App\Enums\Nivel::from($interesado['interes'])->etiqueta() }}</td>
                        <td>{{ $interesado['estrategia'] }}</td>
                        <td>
                            @if ($editable)
                                @can('update', $proyecto)
                                    <form method="POST" action="{{ route('proyectos.inicio.interesados.destroy', [$proyecto, $interesado['id']]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-boton tipo="submit" variante="peligro">Quitar</x-boton>
                                    </form>
                                @endcan
                            @else
                                <span class="text-neutro-500">Solo lectura</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-tabla>

            <h3 class="mb-3 text-base font-semibold">Matriz de poder e interés</h3>
            <div class="mb-6 grid gap-4 sm:grid-cols-2">
                @foreach ($cuadrantes as $cuadrante)
                    <div class="rounded-control border border-neutro-200 bg-neutro-50 p-4">
                        <p class="font-semibold text-neutro-900">{{ $cuadrante['titulo'] }}</p>
                        <p class="mb-2 text-sm text-neutro-600">{{ $cuadrante['guia'] }}</p>
                        @if ($cuadrante['personas'] === [])
                            <p class="text-sm text-neutro-500">Sin interesados en este cuadrante.</p>
                        @else
                            <ul class="list-disc pl-5 text-sm">
                                @foreach ($cuadrante['personas'] as $persona)
                                    <li>{{ $persona['nombre'] }} ({{ $persona['rol'] }})</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($editable)
            @can('update', $proyecto)
                <h3 class="mt-4 mb-3 text-base font-semibold">Añadir interesado</h3>
                @php($opcionesNivel = collect($niveles)->mapWithKeys(fn ($n) => [$n->value => $n->etiqueta()])->all())
                <form method="POST" action="{{ route('proyectos.inicio.interesados.store', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-2">
                    @csrf
                    <x-campo nombre="nombre" id="interesado-nombre" etiqueta="Nombre" requerido />
                    <x-campo nombre="rol" id="interesado-rol" etiqueta="Rol" ayuda="Por ejemplo: Sponsor, Cliente, Usuario clave" requerido />
                    <x-campo nombre="poder" id="interesado-poder" etiqueta="Nivel de poder" tipo="select" :opciones="$opcionesNivel" requerido />
                    <x-campo nombre="interes" id="interesado-interes" etiqueta="Nivel de interés" tipo="select" :opciones="$opcionesNivel" requerido />
                    <x-campo nombre="estrategia" id="interesado-estrategia" etiqueta="Estrategia de gestión" tipo="textarea" rows="2" requerido class="sm:col-span-2" />
                    <div class="sm:col-span-2">
                        <x-boton tipo="submit">Añadir interesado</x-boton>
                    </div>
                </form>
            @endcan
        @endif
    </x-tarjeta>
</x-layout>
