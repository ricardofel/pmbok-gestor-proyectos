{{-- Fase de Cierre: conformidad, lecciones aprendidas, informe final y archivo en solo lectura (spec 009, CU-28, CU-29). --}}
<x-layout titulo="Cierre · {{ $proyecto->nombre }}" :migas="[
    ['texto' => 'Proyectos', 'url' => route('proyectos.index')],
    ['texto' => $proyecto->nombre, 'url' => route('proyectos.show', $proyecto)],
    ['texto' => 'Cierre'],
]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="route('proyectos.show', $proyecto)">Volver al proyecto</x-boton>
    </x-slot:acciones>

    @if ($proyecto->estaArchivado())
        <x-mensaje tipo="info" class="mb-6">El proyecto está archivado: se puede consultar, pero ya no admite cambios.</x-mensaje>
    @elseif (! $enCierre)
        <x-mensaje tipo="info" class="mb-6">El proyecto aún no se encuentra en la fase Cierre. Las acciones de cierre se habilitarán al llegar a esa fase.</x-mensaje>
    @endif

    @error('cierre')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('avance')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('lecciones')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror
    @error('informe')
        <x-mensaje tipo="error" class="mb-4">{{ $message }}</x-mensaje>
    @enderror

    {{-- Verificación de entregables y cambios --}}
    <x-tarjeta titulo="Conformidad del cliente y aceptación formal de entregables" class="mb-6">
        <dl class="mb-4 grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
            <dt class="font-semibold">Entregables aceptados</dt>
            <dd>{{ $precondiciones['entregables_aceptados'] }} de {{ $precondiciones['total_entregables'] }}</dd>
            <dt class="font-semibold">Solicitudes de cambio pendientes</dt>
            <dd>{{ $precondiciones['cambios_pendientes'] }}</dd>
        </dl>

        @if ($precondiciones['entregables_pendientes'] !== [])
            <x-mensaje tipo="aviso" class="mb-4">
                Entregables sin aceptar:
                {{ collect($precondiciones['entregables_pendientes'])->map(fn ($e) => "{$e->nombre} ({$e->estado->etiqueta()})")->join(', ') }}.
            </x-mensaje>
        @elseif ($precondiciones['cambios_pendientes'] > 0)
            <x-mensaje tipo="aviso" class="mb-4">Hay {{ $precondiciones['cambios_pendientes'] }} solicitud(es) de cambio pendientes de resolver.</x-mensaje>
        @else
            <x-mensaje tipo="exito" class="mb-4">Todos los entregables están aceptados y no hay solicitudes de cambio pendientes.</x-mensaje>
        @endif

        @if ($editable)
            @can('update', $proyecto)
                <form method="POST" action="{{ route('proyectos.cierre.conformidad', $proyecto) }}">
                    @csrf
                    <x-boton tipo="submit" variante="secundario">Confirmar conformidad del cliente</x-boton>
                </form>
            @endcan
        @endif
    </x-tarjeta>

    {{-- Informe final frente a la línea base y EVM --}}
    <x-tarjeta titulo="Informe final frente a la línea base" class="mb-6">
        <div class="mb-6 rounded-control border border-neutro-200 bg-neutro-50 p-4">
            <h3 class="mb-2 text-base font-semibold">Resumen de referencia</h3>
            <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[max-content_1fr]">
                <dt class="font-semibold">Alcance (línea base vigente)</dt>
                <dd>{{ $resumen['alcance_elementos'] }} elemento(s) aprobados</dd>
                <dt class="font-semibold">Cronograma (línea base vigente)</dt>
                <dd>{{ $resumen['cronograma_actividades'] }} actividad(es) aprobadas</dd>
                <dt class="font-semibold">Presupuesto aprobado (BAC)</dt>
                <dd>{{ $resumen['bac'] !== null ? '$'.number_format($resumen['bac'], 2) : 'Sin línea base de costo aprobada' }}</dd>
                <dt class="font-semibold">Último corte de valor ganado</dt>
                <dd>
                    @if ($resumen['corte'])
                        @php($corte = $resumen['corte'])
                        PV: ${{ number_format($corte->pv, 2) }} ·
                        EV: ${{ number_format($corte->ev, 2) }} ·
                        AC: ${{ number_format($corte->ac, 2) }} ·
                        CPI: {{ $corte->cpi() !== null ? number_format($corte->cpi(), 2) : '—' }} ·
                        SPI: {{ $corte->spi() !== null ? number_format($corte->spi(), 2) : '—' }} ·
                        BAC: ${{ number_format($corte->bac, 2) }} ·
                        EAC: {{ $corte->eac() !== null ? '$'.number_format($corte->eac(), 2) : '—' }} ·
                        VAC: {{ $corte->vac() !== null ? '$'.number_format($corte->vac(), 2) : '—' }}
                    @else
                        Sin cortes de valor ganado registrados
                    @endif
                </dd>
            </dl>
        </div>

        @if ($informe === null)
            <x-estado-vacio titulo="El informe final aún no ha sido elaborado."
                descripcion="Documenta la comparación de alcance, plazo, costo y calidad frente a las líneas base aprobadas." />
        @else
            <p class="mb-3 text-sm text-neutro-600">Generado el {{ \App\Models\Proyecto::fechaLegible($informe['fecha']) }}</p>
            <dl class="mb-6 grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
                <dt class="font-semibold">Comparación de alcance</dt>
                <dd>{{ $informe['comparacion_alcance'] }}</dd>
                <dt class="font-semibold">Comparación de plazo</dt>
                <dd>{{ $informe['comparacion_plazo'] }}</dd>
                <dt class="font-semibold">Comparación de costo</dt>
                <dd>{{ $informe['comparacion_costo'] }}</dd>
                <dt class="font-semibold">Comparación de calidad</dt>
                <dd>{{ $informe['comparacion_calidad'] }}</dd>
            </dl>
        @endif

        @if ($editable)
            @can('update', $proyecto)
                <h3 class="mt-4 mb-3 text-base font-semibold">{{ $informe === null ? 'Elaborar informe final' : 'Actualizar informe final' }}</h3>
                <form method="POST" action="{{ route('proyectos.cierre.informe.guardar', $proyecto) }}" novalidate class="grid gap-x-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <x-campo nombre="comparacion_alcance" id="informe-alcance" etiqueta="Comparación de alcance" tipo="textarea" rows="3" :valor="$informe['comparacion_alcance'] ?? ''" requerido />
                    <x-campo nombre="comparacion_plazo" id="informe-plazo" etiqueta="Comparación de plazo" tipo="textarea" rows="3" :valor="$informe['comparacion_plazo'] ?? ''" requerido />
                    <x-campo nombre="comparacion_costo" id="informe-costo" etiqueta="Comparación de costo" tipo="textarea" rows="3" :valor="$informe['comparacion_costo'] ?? ''" requerido />
                    <x-campo nombre="comparacion_calidad" id="informe-calidad" etiqueta="Comparación de calidad" tipo="textarea" rows="3" :valor="$informe['comparacion_calidad'] ?? ''" requerido />
                    <div class="sm:col-span-2">
                        <x-boton tipo="submit">Guardar informe final</x-boton>
                    </div>
                </form>
            @endcan
        @endif
    </x-tarjeta>

    {{-- Lecciones aprendidas --}}
    <x-tarjeta titulo="Lecciones aprendidas" class="mb-6">
        @if ($lecciones->isEmpty())
            <x-estado-vacio titulo="Todavía no hay lecciones aprendidas en este proyecto."
                descripcion="Registra las lecciones clave para consulta de futuros proyectos." />
        @else
            <x-tabla titulo="Lecciones de este proyecto" :columnas="['Fecha', 'Fase', 'Descripción', 'Acciones']" class="mb-6">
                @foreach ($lecciones as $leccion)
                    <tr>
                        <td>{{ $leccion->fecha->format('d/m/Y') }}</td>
                        <td>{{ $leccion->fase->etiqueta() }}</td>
                        <td>{{ $leccion->descripcion }}</td>
                        <td>
                            @if ($editable)
                                @can('update', $proyecto)
                                    <form method="POST" action="{{ route('proyectos.cierre.lecciones.destroy', [$proyecto, $leccion]) }}">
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
                <h3 class="mt-4 mb-3 text-base font-semibold">Registrar lección aprendida</h3>
                <form method="POST" action="{{ route('proyectos.cierre.lecciones.store', $proyecto) }}" novalidate>
                    @csrf
                    <x-campo nombre="descripcion" id="leccion-descripcion" etiqueta="Descripción de la lección" tipo="textarea" rows="3" requerido />
                    <x-boton tipo="submit">Registrar lección</x-boton>
                </form>
            @endcan
        @endif

        @if ($otrasLecciones->isNotEmpty())
            <h3 class="mt-6 mb-3 text-base font-semibold">Lecciones consultadas de otros proyectos</h3>
            <x-tabla titulo="Lecciones aprendidas en la organización" :columnas="['Proyecto', 'Fecha', 'Descripción']">
                @foreach ($otrasLecciones as $leccion)
                    <tr>
                        <td>{{ $leccion->proyecto?->nombre ?? 'Proyecto' }}</td>
                        <td>{{ $leccion->fecha->format('d/m/Y') }}</td>
                        <td>{{ $leccion->descripcion }}</td>
                    </tr>
                @endforeach
            </x-tabla>
        @endif
    </x-tarjeta>

    {{-- Cierre formal y archivo en solo lectura --}}
    @if ($enCierre && ! $proyecto->estaArchivado())
        <x-tarjeta titulo="Cierre formal del proyecto">
            @if ($editable)
                @can('update', $proyecto)
                    <form method="POST" action="{{ route('proyectos.cierre.proponer', $proyecto) }}" novalidate>
                        @csrf
                        <x-campo nombre="comentario" id="cierre-comentario-propuesta" etiqueta="Comentario para el Aprobador (opcional)" tipo="textarea" rows="2" />
                        <x-boton tipo="submit">Proponer cierre y archivo del proyecto</x-boton>
                    </form>
                @endcan
            @elseif ($esperandoAprobacion)
                <x-mensaje tipo="info" class="mb-4">El cierre ha sido propuesto y espera la aprobación de un Aprobador.</x-mensaje>
                @can('aprobar', $proyecto)
                    <form method="POST" action="{{ route('proyectos.cierre.aprobar', $proyecto) }}" novalidate>
                        @csrf
                        <x-campo nombre="comentario" id="cierre-comentario-aprobacion" etiqueta="Comentario de aprobación del cierre" tipo="textarea" rows="2" requerido />
                        <div class="flex flex-wrap items-center gap-2">
                            <x-boton tipo="submit">Aprobar cierre y archivar proyecto</x-boton>
                            <x-boton tipo="submit" variante="peligro" formaction="{{ route('proyectos.avance.rechazar', $proyecto) }}">Rechazar el cierre</x-boton>
                        </div>
                    </form>
                @endcan
            @endif
        </x-tarjeta>
    @endif
</x-layout>
