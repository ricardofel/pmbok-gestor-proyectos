{{-- Solicitudes de cambio (spec 007, CU-25 y CU-26): el gerente propone, un Aprobador decide. --}}
@php
    $fechaHora = fn ($fecha): string => $fecha ? $fecha->timezone(config('app.timezone'))->format('d/m/Y H:i') : '—';
    $insignias = ['propuesta' => 'aviso', 'aprobada' => 'exito', 'rechazada' => 'peligro'];
@endphp

<x-tarjeta titulo="Solicitudes de cambio" class="mb-6">
    @if ($solicitudes->isEmpty())
        <p class="mb-4 text-neutro-600">Todavía no hay solicitudes de cambio.</p>
    @endif

    @foreach ($solicitudes as $solicitud)
        <article class="mb-4 rounded-control border border-neutro-200 p-4" aria-labelledby="solicitud-{{ $solicitud->id }}">
            <div class="flex flex-wrap items-center gap-2">
                <h3 id="solicitud-{{ $solicitud->id }}" class="font-semibold">{{ $solicitud->descripcion }}</h3>
                <x-insignia :tipo="$insignias[$solicitud->estado->value]">{{ $solicitud->estado->etiqueta() }}</x-insignia>
            </div>
            <p class="text-sm text-neutro-700">
                Línea base de {{ mb_strtolower($solicitud->tipo_linea_base->etiqueta()) }} · propuesta por
                {{ $nombres[$solicitud->solicitante_id] ?? 'Persona eliminada' }} el {{ $fechaHora($solicitud->fecha) }}
            </p>
            @if ($solicitud->resuelta_por)
                <p class="text-sm text-neutro-700">
                    {{ $solicitud->estado->etiqueta() }} por {{ $nombres[$solicitud->resuelta_por] ?? 'Persona eliminada' }} el {{ $fechaHora($solicitud->fecha_resolucion) }}.
                    @if ($solicitud->motivo_rechazo)
                        Motivo: {{ $solicitud->motivo_rechazo }}
                    @endif
                </p>
            @endif

            <details class="mt-2">
                <summary class="cursor-pointer text-sm font-medium text-marca-700">Justificación, impacto y contenido propuesto</summary>
                <dl class="mt-2 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[max-content_1fr]">
                    <dt class="font-semibold">Justificación</dt>
                    <dd>{{ $solicitud->justificacion }}</dd>
                    <dt class="font-semibold">Análisis de impacto</dt>
                    <dd>{{ $solicitud->analisis_impacto }}</dd>
                </dl>
                <pre class="mt-2 whitespace-pre-wrap rounded-control bg-neutro-50 p-3 text-sm">{{ $contenidoPropuesto[$solicitud->id] }}</pre>
            </details>

            @if ($puedeAprobar && $solicitud->estado === \App\Enums\EstadoSolicitudCambio::Propuesta)
                <div class="mt-3 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('proyectos.cambios.aprobar', [$proyecto, $solicitud]) }}">
                        @csrf
                        <x-boton tipo="submit">Aprobar</x-boton>
                    </form>
                    <x-boton variante="peligro" command="show-modal" commandfor="rechazar-{{ $solicitud->id }}">Rechazar</x-boton>
                </div>
                <x-dialogo-confirmacion id="rechazar-{{ $solicitud->id }}" titulo="¿Rechazar la solicitud?" texto-confirmar="Rechazar"
                                        :accion="route('proyectos.cambios.rechazar', [$proyecto, $solicitud])">
                    <p class="mb-3">La línea base no cambiará y el gerente verá el motivo.</p>
                    <x-campo nombre="motivo" etiqueta="Motivo" tipo="textarea" requerido id="motivo-{{ $solicitud->id }}" maxlength="2000" />
                </x-dialogo-confirmacion>
            @endif
        </article>
    @endforeach

    @if ($puedeEditar)
        <h3 class="mb-2 mt-4 font-semibold">Proponer un cambio</h3>
        @if ($contenidoVigente === [])
            <p class="text-neutro-600">Ninguna línea base está aprobada todavía: no hay nada que cambiar.</p>
        @endif

        @foreach ($contenidoVigente as $tipo => $texto)
            @if (in_array($tipo, $tiposConPendiente, true))
                <p class="mb-3 text-sm text-neutro-700">
                    La línea base de {{ mb_strtolower(\App\Enums\TipoLineaBase::from($tipo)->etiqueta()) }} tiene una solicitud pendiente: se propone otro cambio cuando se decida.
                </p>
                @continue
            @endif
            @php($esEste = old('tipo_linea_base') === $tipo)
            <details class="mb-3 rounded-control border border-neutro-200 p-3" @if ($esEste) open @endif>
                <summary class="cursor-pointer font-medium">Cambiar la línea base de {{ mb_strtolower(\App\Enums\TipoLineaBase::from($tipo)->etiqueta()) }}</summary>
                <form method="POST" action="{{ route('proyectos.cambios.store', $proyecto) }}" class="mt-3" novalidate>
                    @csrf
                    <input type="hidden" name="tipo_linea_base" value="{{ $tipo }}">
                    <x-campo nombre="descripcion" etiqueta="Descripción" requerido maxlength="200" id="descripcion-{{ $tipo }}" :error="$esEste ? null : ''" />
                    <x-campo nombre="justificacion" etiqueta="Justificación" tipo="textarea" requerido maxlength="2000" id="justificacion-{{ $tipo }}" :error="$esEste ? null : ''" />
                    <x-campo nombre="analisis_impacto" etiqueta="Análisis de impacto" tipo="textarea" requerido maxlength="2000"
                             id="analisis-{{ $tipo }}" :error="$esEste ? null : ''" ayuda="Qué cambia en el alcance, el plazo, el costo o la calidad." />
                    <x-campo nombre="contenido" etiqueta="Contenido nuevo completo" tipo="textarea" requerido maxlength="10000"
                             id="contenido-{{ $tipo }}" :valor="$texto" :error="$esEste ? null : ''"
                             ayuda="Una fila por línea: {{ $formatos[$tipo] }}. Empieza con la versión vigente: edítala." />
                    <x-boton tipo="submit">Proponer el cambio</x-boton>
                </form>
            </details>
        @endforeach
    @endif
</x-tarjeta>
