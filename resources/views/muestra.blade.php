{{--
    Página de muestra de la base visual (spec 017), solo en el entorno local (GET /muestra).
    Enseña todos los componentes con datos de ejemplo. Guía de uso: specs/017-base-visual/contracts/componentes.md.
--}}
<x-layout titulo="Componentes de la base visual" :migas="[['texto' => 'Inicio', 'url' => url('/')], ['texto' => 'Componentes']]">
    <x-slot:acciones>
        <x-boton variante="secundario" :href="url('/login')">Ver inicio de sesión</x-boton>
    </x-slot:acciones>

    <div class="space-y-8">
        @if (request()->boolean('confirmado'))
            <x-mensaje tipo="exito">Acción confirmada desde el diálogo de ejemplo.</x-mensaje>
        @endif

        <x-tarjeta titulo="Botones">
            <div class="flex flex-wrap items-center gap-3">
                <x-boton>Guardar cambios</x-boton>
                <x-boton variante="secundario">Cancelar</x-boton>
                <x-boton variante="peligro">Eliminar</x-boton>
                <x-boton variante="enlace" href="#contenido">Enlace con aspecto de botón</x-boton>
                <x-boton disabled>Deshabilitado</x-boton>
            </div>
        </x-tarjeta>

        <x-tarjeta titulo="Mensajes">
            <div class="space-y-3">
                <x-mensaje tipo="exito">El acta de constitución se guardó.</x-mensaje>
                <x-mensaje tipo="info">El proyecto está en la fase de Planificación.</x-mensaje>
                <x-mensaje tipo="aviso">Falta aprobar la línea base de costo.</x-mensaje>
                <x-mensaje tipo="error">No se pudo avanzar de fase: faltan entregables obligatorios.</x-mensaje>
            </div>
        </x-tarjeta>

        <div class="grid gap-8 lg:grid-cols-2">
            <x-tarjeta titulo="Insignias de estado">
                <div class="flex flex-wrap gap-2">
                    <x-insignia>Borrador</x-insignia>
                    <x-insignia tipo="info">En revisión</x-insignia>
                    <x-insignia tipo="exito">Aprobada</x-insignia>
                    <x-insignia tipo="aviso">Pendiente</x-insignia>
                    <x-insignia tipo="peligro">Rechazada</x-insignia>
                </div>
            </x-tarjeta>

            <x-tarjeta titulo="Semáforos">
                <ul class="space-y-2">
                    <li><x-semaforo estado="verde" /></li>
                    <li><x-semaforo estado="amarillo" /></li>
                    <li><x-semaforo estado="rojo" /></li>
                    <li><x-semaforo estado="verde" etiqueta="CPI 1,05 · bajo presupuesto" /></li>
                </ul>
            </x-tarjeta>
        </div>

        <x-tabla titulo="Proyectos del portafolio" :columnas="['Proyecto', 'Fase', 'Estado', 'Avance (CPI)']">
            <tr>
                <td>Portal de matrículas</td>
                <td>Ejecución</td>
                <td><x-insignia tipo="exito">Aprobado</x-insignia></td>
                <td><x-semaforo estado="verde" etiqueta="1,05" /></td>
            </tr>
            <tr>
                <td>App de biblioteca</td>
                <td>Seguimiento y control</td>
                <td><x-insignia tipo="aviso">Cambio pendiente</x-insignia></td>
                <td><x-semaforo estado="amarillo" etiqueta="0,93" /></td>
            </tr>
            <tr>
                <td>Sistema de tutorías</td>
                <td>Planificación</td>
                <td><x-insignia tipo="peligro">Retrasado</x-insignia></td>
                <td><x-semaforo estado="rojo" etiqueta="0,78" /></td>
            </tr>
        </x-tabla>

        <div class="grid gap-8 lg:grid-cols-2">
            <x-tarjeta titulo="Formulario con errores por campo">
                <form method="GET" action="{{ url('/muestra') }}">
                    <x-campo nombre="nombre" etiqueta="Nombre del proyecto" requerido ayuda="Entre 3 y 120 caracteres."
                             error="El nombre del proyecto es obligatorio." />
                    <x-campo nombre="correo_gerente" etiqueta="Correo del gerente" tipo="email" valor="gerente@utpl.edu.ec" autocomplete="email" />
                    <x-campo nombre="presupuesto" etiqueta="Presupuesto (USD)" tipo="number" valor="15000" min="0" step="0.01" />
                    <x-campo nombre="inicio" etiqueta="Fecha de inicio" tipo="date" valor="2026-12-07" />
                    <x-campo nombre="fase" etiqueta="Fase" tipo="select" valor="inicio"
                             :opciones="['inicio' => 'Inicio', 'planificacion' => 'Planificación', 'ejecucion' => 'Ejecución', 'seguimiento' => 'Seguimiento y control', 'cierre' => 'Cierre']" />
                    <x-campo nombre="descripcion" etiqueta="Descripción" tipo="textarea" valor="Gestión de matrículas en línea." />
                    <x-boton tipo="submit">Guardar proyecto</x-boton>
                </form>
            </x-tarjeta>

            <div class="space-y-8">
                <x-tarjeta titulo="Estado vacío">
                    <x-estado-vacio titulo="Aún no hay riesgos registrados"
                                    descripcion="Registra el primer riesgo para calcular su severidad.">
                        <x-boton href="#contenido">Registrar riesgo</x-boton>
                    </x-estado-vacio>
                </x-tarjeta>

                <x-tarjeta titulo="Diálogo de confirmación">
                    <p class="mb-4 text-sm text-neutro-700">Ábrelo, prueba Escape y Cancelar (tiene el foco) y luego Confirmar.</p>
                    <x-slot:pie>
                        <x-boton variante="peligro" command="show-modal" commandfor="dialogo-ejemplo">Archivar proyecto</x-boton>
                    </x-slot:pie>
                </x-tarjeta>
            </div>
        </div>
    </div>

    <x-dialogo-confirmacion id="dialogo-ejemplo" titulo="¿Archivar el proyecto?" :accion="url('/muestra')" metodo="GET"
                            texto-confirmar="Archivar">
        El proyecto «Portal de matrículas» dejará de aparecer en el portafolio activo. Podrás consultarlo en el archivo.
        <input type="hidden" name="confirmado" value="1">
    </x-dialogo-confirmacion>
</x-layout>
