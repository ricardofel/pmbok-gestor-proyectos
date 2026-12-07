{{-- Fase de Planificación: plan, RACI, riesgos y líneas base iniciales (spec 004, CU-16 a CU-18, CU-41). --}}
<x-layout titulo="Planificación · {{ $proyecto->nombre }}" :migas="[
    ['texto' => 'Proyectos', 'url' => route('proyectos.index')],
    ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)],
    ['texto' => 'Planificación'],
]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="route('proyectos.show', $proyecto)">Volver al proyecto</x-boton>
    </x-slot:acciones>

    @if ($enInicioAun)
        <x-mensaje tipo="info" class="mb-6">El proyecto aún se encuentra en la fase Inicio. La planificación se habilitará al aprobar el avance a Planificación.</x-mensaje>
    @endif

    @error('plan')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('raci')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('riesgos')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('linea_base')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror

    {{-- Plan del proyecto --}}
    <x-tarjeta titulo="Plan del proyecto" class="mb-6">
        @if ($plan === null || ($plan['plan_comunicaciones'] === '' && $plan['criterios_calidad'] === []))
            <x-estado-vacio titulo="El plan del proyecto todavía no ha sido definido."
                descripcion="Selecciona el enfoque de desarrollo, el plan de comunicaciones y los criterios de calidad." />
        @else
            <dl class="mb-6 grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
                <dt class="font-semibold">Enfoque de desarrollo</dt>
                <dd>{{ \App\Enums\EnfoqueDesarrollo::from($plan['enfoque'])->etiqueta() }}</dd>
                <dt class="font-semibold">Plan de comunicaciones</dt>
                <dd>{{ $plan['plan_comunicaciones'] }}</dd>
                <dt class="font-semibold">Criterios de calidad</dt>
                <dd>
                    <ul class="list-disc pl-5">
                        @foreach ($plan['criterios_calidad'] as $criterio)
                            <li>{{ $criterio }}</li>
                        @endforeach
                    </ul>
                </dd>
            </dl>
        @endif

        @if ($editable)
            @can('update', $proyecto)
                @php($opcionesEnfoque = collect($enfoques)->mapWithKeys(fn ($e) => [$e->value => $e->etiqueta()])->all())
                <h3 class="mt-4 mb-3 text-base font-semibold">Definir o actualizar el plan</h3>
                <form method="POST" action="{{ route('proyectos.planificacion.plan.guardar', $proyecto) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-campo nombre="enfoque" id="plan-enfoque" etiqueta="Enfoque de desarrollo" tipo="select" :opciones="$opcionesEnfoque" :valor="$plan['enfoque'] ?? ''" requerido />
                    <x-campo nombre="plan_comunicaciones" id="plan-comunicaciones" etiqueta="Plan de comunicaciones" tipo="textarea" rows="3" :valor="$plan['plan_comunicaciones'] ?? ''" requerido />
                    <x-campo nombre="criterios_calidad" id="plan-criterios" etiqueta="Criterios de calidad" tipo="textarea" rows="3" ayuda="Escribe un criterio por línea." :valor="implode(PHP_EOL, $plan['criterios_calidad'] ?? [])" requerido />
                    <x-boton tipo="submit">Guardar plan del proyecto</x-boton>
                </form>
            @endcan
        @endif
    </x-tarjeta>

    {{-- Matriz RACI --}}
    <x-tarjeta titulo="Matriz RACI" class="mb-6">
        @if ($raci === [])
            <x-estado-vacio titulo="Sin asignaciones en la matriz RACI."
                descripcion="Asigna quién es Responsable (R), Aprobador (A), Consultado (C) o Informado (I) por actividad." />
        @else
            <x-tabla titulo="Asignaciones RACI" :columnas="['Actividad', 'Persona', 'Responsabilidad', 'Acciones']" class="mb-6">
                @foreach ($raci as $indice => $fila)
                    <tr>
                        <td>{{ $fila['actividad'] }}</td>
                        <td>{{ $fila['persona'] }}</td>
                        <td>
                            <x-insignia tipo="info">{{ $fila['responsabilidad'] }}</x-insignia>
                            {{ \App\Enums\ResponsabilidadRaci::from($fila['responsabilidad'])->etiqueta() }}
                        </td>
                        <td>
                            @if ($editable)
                                @can('update', $proyecto)
                                    <form method="POST" action="{{ route('proyectos.planificacion.raci.destroy', [$proyecto, $indice]) }}">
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
        @endif

        @if ($editable)
            @can('update', $proyecto)
                @php($opcionesRaci = collect($responsabilidades)->mapWithKeys(fn ($r) => [$r->value => "{$r->value} · {$r->etiqueta()}"])->all())
                <h3 class="mt-4 mb-3 text-base font-semibold">Añadir asignación RACI</h3>
                <form method="POST" action="{{ route('proyectos.planificacion.raci.store', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-3">
                    @csrf
                    <x-campo nombre="actividad" id="raci-actividad" etiqueta="Actividad" requerido />
                    <x-campo nombre="persona" id="raci-persona" etiqueta="Persona o rol" requerido />
                    <x-campo nombre="responsabilidad" id="raci-responsabilidad" etiqueta="Responsabilidad" tipo="select" :opciones="$opcionesRaci" requerido />
                    <div class="sm:col-span-3">
                        <x-boton tipo="submit">Añadir a la matriz RACI</x-boton>
                    </div>
                </form>
            @endcan
        @endif
    </x-tarjeta>

    {{-- Registro de riesgos --}}
    <x-tarjeta titulo="Registro de riesgos" class="mb-6">
        @if ($riesgos->isEmpty())
            <x-estado-vacio titulo="No hay riesgos registrados."
                descripcion="Registra los riesgos identificados con su probabilidad (1–5) e impacto (1–5) para calcular su severidad." />
        @else
            <x-tabla titulo="Riesgos identificados" :columnas="['Descripción', 'Probabilidad', 'Impacto', 'Severidad', 'Respuesta', 'Responsable', 'Estado', 'Acciones']" class="mb-6">
                @foreach ($riesgos as $riesgo)
                    @php($nivel = $riesgo->nivel())
                    @php($tipoInsignia = match ($nivel) {
                        \App\Enums\Severidad::Alta => 'peligro',
                        \App\Enums\Severidad::Media => 'aviso',
                        \App\Enums\Severidad::Baja => 'exito',
                    })
                    <tr>
                        <td>
                            {{ $riesgo->descripcion }}
                            @if ($riesgo->disparadores)
                                <p class="text-xs text-neutro-600">Disparador: {{ $riesgo->disparadores }}</p>
                            @endif
                        </td>
                        <td>{{ $riesgo->probabilidad }}</td>
                        <td>{{ $riesgo->impacto }}</td>
                        <td>
                            {{ $riesgo->severidad() }}
                            <x-insignia :tipo="$tipoInsignia">{{ $nivel->etiqueta() }}</x-insignia>
                        </td>
                        <td>{{ $riesgo->respuesta }}</td>
                        <td>{{ $riesgo->responsable }}</td>
                        <td>{{ $riesgo->estado->etiqueta() }}</td>
                        <td>
                            @if ($editable)
                                @can('update', $proyecto)
                                    <form method="POST" action="{{ route('proyectos.planificacion.riesgos.destroy', [$proyecto, $riesgo]) }}">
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
        @endif

        @if ($editable)
            @can('update', $proyecto)
                <h3 class="mt-4 mb-3 text-base font-semibold">Registrar riesgo</h3>
                <form method="POST" action="{{ route('proyectos.planificacion.riesgos.store', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-2">
                    @csrf
                    <x-campo nombre="descripcion" id="riesgo-descripcion" etiqueta="Descripción" requerido class="sm:col-span-2" />
                    <x-campo nombre="probabilidad" id="riesgo-probabilidad" etiqueta="Probabilidad (1 a 5)" tipo="number" min="1" max="5" requerido />
                    <x-campo nombre="impacto" id="riesgo-impacto" etiqueta="Impacto (1 a 5)" tipo="number" min="1" max="5" requerido />
                    <x-campo nombre="respuesta" id="riesgo-respuesta" etiqueta="Plan de respuesta" requerido />
                    <x-campo nombre="responsable" id="riesgo-responsable" etiqueta="Responsable" requerido />
                    <x-campo nombre="disparadores" id="riesgo-disparadores" etiqueta="Disparadores (opcional)" class="sm:col-span-2" />
                    <div class="sm:col-span-2">
                        <x-boton tipo="submit">Registrar riesgo</x-boton>
                    </div>
                </form>
            @endcan
        @endif
    </x-tarjeta>

    {{-- Líneas base: Alcance (EDT), Cronograma y Costo (Presupuesto) --}}
    <x-tarjeta titulo="Líneas base (Alcance, Cronograma y Costo)" class="mb-6">
        @if ($editable && $listasParaAprobar)
            @can('aprobar', $proyecto)
                <div class="mb-6 rounded-control border border-marca-300 bg-marca-50 p-4">
                    <p class="mb-3 text-sm font-medium text-marca-900">Las tres líneas base tienen elementos propuestos y esperan aprobación.</p>
                    <form method="POST" action="{{ route('proyectos.planificacion.lineas-base.aprobar', $proyecto) }}">
                        @csrf
                        <x-boton tipo="submit">Aprobar todas las líneas base</x-boton>
                    </form>
                </div>
            @endcan
        @endif

        {{-- Alcance (EDT) --}}
        <section class="mb-8 border-b border-neutro-200 pb-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-semibold">Línea base de alcance (EDT / Backlog)</h3>
                @if ($alcance)
                    <x-insignia :tipo="$alcance->vigente ? 'exito' : 'aviso'">
                        {{ $alcance->vigente ? "Aprobada v{$alcance->version}" : "Propuesta v{$alcance->version}" }}
                    </x-insignia>
                @endif
            </div>
            @php($elementos = $alcance->snapshot['elementos'] ?? [])
            @if ($elementos === [])
                <p class="mb-4 text-sm text-neutro-600">Sin elementos de alcance propuestos todavía.</p>
            @else
                <x-tabla titulo="Elementos del alcance" :columnas="['Nombre', 'Tipo', 'Prioridad', 'Acciones']" class="mb-4">
                    @foreach ($elementos as $indice => $elemento)
                        <tr>
                            <td>{{ $elemento['nombre'] }}</td>
                            <td>{{ $elemento['tipo'] }}</td>
                            <td>{{ $elemento['prioridad'] }}</td>
                            <td>
                                @if ($editable && ($alcance?->fecha_aprobacion === null))
                                    @can('update', $proyecto)
                                        <form method="POST" action="{{ route('proyectos.planificacion.alcance.destroy', [$proyecto, $indice]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-boton tipo="submit" variante="peligro">Quitar</x-boton>
                                        </form>
                                    @endcan
                                @else
                                    <span class="text-neutro-500">Bloqueado</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabla>
            @endif

            @if ($editable && ($alcance?->fecha_aprobacion === null))
                @can('update', $proyecto)
                    <form method="POST" action="{{ route('proyectos.planificacion.alcance.store', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-3">
                        @csrf
                        <x-campo nombre="nombre" id="alcance-nombre" etiqueta="Elemento o paquete de trabajo" requerido />
                        <x-campo nombre="tipo" id="alcance-tipo" etiqueta="Tipo" ayuda="Por ejemplo: paquete de trabajo, historia" requerido />
                        <x-campo nombre="prioridad" id="alcance-prioridad" etiqueta="Prioridad" tipo="number" min="1" max="100" requerido />
                        <div class="sm:col-span-3">
                            <x-boton tipo="submit" variante="secundario">Añadir elemento al alcance</x-boton>
                        </div>
                    </form>
                @endcan
            @endif
        </section>

        {{-- Cronograma --}}
        <section class="mb-8 border-b border-neutro-200 pb-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-semibold">Línea base de cronograma (actividades e hitos)</h3>
                @if ($cronograma)
                    <x-insignia :tipo="$cronograma->vigente ? 'exito' : 'aviso'">
                        {{ $cronograma->vigente ? "Aprobada v{$cronograma->version}" : "Propuesta v{$cronograma->version}" }}
                    </x-insignia>
                @endif
            </div>
            @php($actividades = $cronograma->snapshot['actividades'] ?? [])
            @if ($actividades === [])
                <p class="mb-4 text-sm text-neutro-600">Sin actividades ni hitos propuestos todavía.</p>
            @else
                <x-tabla titulo="Cronograma de actividades e hitos" :columnas="['Nombre', 'Inicio', 'Fin', 'Tipo', 'Acciones']" class="mb-4">
                    @foreach ($actividades as $indice => $actividad)
                        <tr>
                            <td>{{ $actividad['nombre'] }}</td>
                            <td>{{ $actividad['inicio'] }}</td>
                            <td>{{ $actividad['fin'] }}</td>
                            <td>
                                <x-insignia :tipo="$actividad['es_hito'] ? 'info' : 'neutro'">
                                    {{ $actividad['es_hito'] ? 'Hito' : 'Actividad' }}
                                </x-insignia>
                            </td>
                            <td>
                                @if ($editable && ($cronograma?->fecha_aprobacion === null))
                                    @can('update', $proyecto)
                                        <form method="POST" action="{{ route('proyectos.planificacion.cronograma.destroy', [$proyecto, $indice]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-boton tipo="submit" variante="peligro">Quitar</x-boton>
                                        </form>
                                    @endcan
                                @else
                                    <span class="text-neutro-500">Bloqueado</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabla>
            @endif

            @if ($editable && ($cronograma?->fecha_aprobacion === null))
                @can('update', $proyecto)
                    <form method="POST" action="{{ route('proyectos.planificacion.cronograma.store', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-3">
                        @csrf
                        <x-campo nombre="nombre" id="cronograma-nombre" etiqueta="Actividad o hito" requerido />
                        <x-campo nombre="inicio" id="cronograma-inicio" etiqueta="Fecha de inicio" tipo="date" requerido />
                        <x-campo nombre="fin" id="cronograma-fin" etiqueta="Fecha de fin" tipo="date" requerido />
                        <div class="mb-4 flex items-center gap-2 sm:col-span-3">
                            <input id="cronograma-hito" type="checkbox" name="es_hito" value="1" class="h-4 w-4 rounded-control border-neutro-400 text-marca-600">
                            <label for="cronograma-hito" class="text-sm font-medium text-neutro-800">Es un hito</label>
                        </div>
                        <div class="sm:col-span-3">
                            <x-boton tipo="submit" variante="secundario">Añadir al cronograma</x-boton>
                        </div>
                    </form>
                @endcan
            @endif
        </section>

        {{-- Costo (Presupuesto por partidas) --}}
        <section>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-semibold">Línea base de costo (presupuesto por partidas)</h3>
                @if ($costo)
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-neutro-900">Presupuesto total (BAC): ${{ number_format($costo->montoTotal(), 2) }}</span>
                        <x-insignia :tipo="$costo->vigente ? 'exito' : 'aviso'">
                            {{ $costo->vigente ? "Aprobada v{$costo->version}" : "Propuesta v{$costo->version}" }}
                        </x-insignia>
                    </div>
                @endif
            </div>
            @php($partidas = $costo->snapshot['partidas'] ?? [])
            @if ($partidas === [])
                <p class="mb-4 text-sm text-neutro-600">Sin partidas presupuestarias propuestas todavía.</p>
            @else
                <x-tabla titulo="Partidas del presupuesto" :columnas="['Concepto', 'Monto', 'Acciones']" class="mb-4">
                    @foreach ($partidas as $indice => $partida)
                        <tr>
                            <td>{{ $partida['concepto'] }}</td>
                            <td>${{ number_format((float) $partida['monto'], 2) }}</td>
                            <td>
                                @if ($editable && ($costo?->fecha_aprobacion === null))
                                    @can('update', $proyecto)
                                        <form method="POST" action="{{ route('proyectos.planificacion.costo.destroy', [$proyecto, $indice]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-boton tipo="submit" variante="peligro">Quitar</x-boton>
                                        </form>
                                    @endcan
                                @else
                                    <span class="text-neutro-500">Bloqueado</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabla>
            @endif

            @if ($editable && ($costo?->fecha_aprobacion === null))
                @can('update', $proyecto)
                    <form method="POST" action="{{ route('proyectos.planificacion.costo.store', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-2">
                        @csrf
                        <x-campo nombre="concepto" id="costo-concepto" etiqueta="Concepto de la partida" requerido />
                        <x-campo nombre="monto" id="costo-monto" etiqueta="Monto" tipo="number" step="0.01" min="0.01" requerido />
                        <div class="sm:col-span-2">
                            <x-boton tipo="submit" variante="secundario">Añadir partida</x-boton>
                        </div>
                    </form>
                @endcan
            @endif
        </section>
    </x-tarjeta>
</x-layout>
