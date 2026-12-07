<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EnfoqueDesarrollo;
use App\Enums\EstadoProyecto;
use App\Enums\EstadoRiesgo;
use App\Enums\Fase;
use App\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\Usuario;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de la fase de Planificación (spec 004, CU-16, CU-17, CU-18, CU-41):
 * plan del proyecto, matriz RACI, riesgos y líneas base iniciales de alcance, cronograma y costo.
 *
 * @phpstan-import-type AsignacionRaci from Proyecto
 * @phpstan-import-type Plan from Proyecto
 * @phpstan-import-type Snapshot from LineaBase
 */
final class PlanificacionDelProyecto
{
    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly Fases $fases,
    ) {}

    /**
     * @param  array{enfoque: string, plan_comunicaciones: string, criterios_calidad: list<string>}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Planificación en curso
     */
    public function guardarPlan(Usuario $gerente, Proyecto $proyecto, array $datos): Proyecto
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'plan');

        $anterior = $proyecto->plan;
        /** @var Plan $plan */
        $plan = [
            'enfoque' => $datos['enfoque'],
            'plan_comunicaciones' => $datos['plan_comunicaciones'],
            'criterios_calidad' => $datos['criterios_calidad'],
            'raci' => $anterior['raci'] ?? [],
        ];

        $proyecto->plan = $plan;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'plan',
            $proyecto->id,
            $anterior,
            $plan,
            $gerente,
        );

        $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Planificacion, 'plan-del-proyecto', true);

        return $proyecto;
    }

    /**
     * @param  array{actividad: string, persona: string, responsabilidad: string}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Planificación en curso
     */
    public function agregarRaci(Usuario $gerente, Proyecto $proyecto, array $datos): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'raci');

        $plan = $proyecto->plan ?? [
            'enfoque' => EnfoqueDesarrollo::Predictivo->value,
            'plan_comunicaciones' => '',
            'criterios_calidad' => [],
            'raci' => [],
        ];

        /** @var AsignacionRaci $fila */
        $fila = [
            'actividad' => $datos['actividad'],
            'persona' => $datos['persona'],
            'responsabilidad' => $datos['responsabilidad'],
        ];

        $plan['raci'][] = $fila;
        $proyecto->plan = $plan;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Alta,
            'raci',
            $proyecto->id,
            null,
            $fila,
            $gerente,
        );

        $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Planificacion, 'matriz-raci', true);
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Planificación en curso
     */
    public function quitarRaci(Usuario $gerente, Proyecto $proyecto, int $indice): bool
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'raci');

        $plan = $proyecto->plan;
        if ($plan === null || ! isset($plan['raci'][$indice])) {
            return false;
        }

        $eliminada = $plan['raci'][$indice];
        array_splice($plan['raci'], $indice, 1);
        $proyecto->plan = $plan;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Baja,
            'raci',
            $proyecto->id,
            $eliminada,
            null,
            $gerente,
        );

        if ($plan['raci'] === []) {
            $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Planificacion, 'matriz-raci', false);
        }

        return true;
    }

    /**
     * @param  array{descripcion: string, probabilidad: int, impacto: int, respuesta: string, responsable: string, disparadores?: string|null}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Planificación en curso
     */
    public function registrarRiesgo(Usuario $gerente, Proyecto $proyecto, array $datos): Riesgo
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'riesgos');

        $riesgo = Riesgo::create([
            'proyecto_id' => $proyecto->id,
            'descripcion' => $datos['descripcion'],
            'probabilidad' => $datos['probabilidad'],
            'impacto' => $datos['impacto'],
            'respuesta' => $datos['respuesta'],
            'responsable' => $datos['responsable'],
            'disparadores' => $datos['disparadores'] ?? null,
            'estado' => EstadoRiesgo::Abierto,
        ]);

        $this->auditoria->registrar(
            AccionAuditoria::Alta,
            'riesgo',
            $riesgo->id,
            null,
            [
                'proyecto_id' => $proyecto->id,
                'descripcion' => $riesgo->descripcion,
                'severidad' => $riesgo->severidad(),
            ],
            $gerente,
        );

        $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Planificacion, 'registro-de-riesgos', true);

        return $riesgo;
    }

    /**
     * @param  array{descripcion: string, probabilidad: int, impacto: int, respuesta: string, responsable: string, disparadores?: string|null}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Planificación en curso
     */
    public function actualizarRiesgo(Usuario $gerente, Proyecto $proyecto, Riesgo $riesgo, array $datos): Riesgo
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'riesgos');

        $anterior = [
            'descripcion' => $riesgo->descripcion,
            'probabilidad' => $riesgo->probabilidad,
            'impacto' => $riesgo->impacto,
            'severidad' => $riesgo->severidad(),
        ];

        $riesgo->fill([
            'descripcion' => $datos['descripcion'],
            'probabilidad' => $datos['probabilidad'],
            'impacto' => $datos['impacto'],
            'respuesta' => $datos['respuesta'],
            'responsable' => $datos['responsable'],
            'disparadores' => $datos['disparadores'] ?? null,
        ]);
        $riesgo->save();

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'riesgo',
            $riesgo->id,
            $anterior,
            [
                'descripcion' => $riesgo->descripcion,
                'probabilidad' => $riesgo->probabilidad,
                'impacto' => $riesgo->impacto,
                'severidad' => $riesgo->severidad(),
            ],
            $gerente,
        );

        return $riesgo;
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Planificación en curso
     */
    public function quitarRiesgo(Usuario $gerente, Proyecto $proyecto, Riesgo $riesgo): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'riesgos');

        $anterior = [
            'proyecto_id' => $proyecto->id,
            'descripcion' => $riesgo->descripcion,
            'severidad' => $riesgo->severidad(),
        ];
        $riesgoId = $riesgo->id;
        $riesgo->delete();

        $this->auditoria->registrar(
            AccionAuditoria::Baja,
            'riesgo',
            $riesgoId,
            $anterior,
            null,
            $gerente,
        );

        if ($proyecto->riesgos()->count() === 0) {
            $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Planificacion, 'registro-de-riesgos', false);
        }
    }

    /**
     * @param  array{nombre: string, tipo: string, prioridad: int}  $elemento
     */
    public function agregarElementoAlcance(Usuario $gerente, Proyecto $proyecto, array $elemento): LineaBase
    {
        return $this->modificarPropuesta($gerente, $proyecto, TipoLineaBase::Alcance, 'elementos', function (array $items) use ($elemento): array {
            $items[] = [
                'nombre' => $elemento['nombre'],
                'tipo' => $elemento['tipo'],
                'prioridad' => $elemento['prioridad'],
            ];

            return $items;
        });
    }

    public function quitarElementoAlcance(Usuario $gerente, Proyecto $proyecto, int $indice): LineaBase
    {
        return $this->quitarItemPropuesta($gerente, $proyecto, TipoLineaBase::Alcance, 'elementos', $indice);
    }

    /**
     * @param  array{nombre: string, inicio: string, fin: string, es_hito: bool}  $actividad
     */
    public function agregarActividadCronograma(Usuario $gerente, Proyecto $proyecto, array $actividad): LineaBase
    {
        return $this->modificarPropuesta($gerente, $proyecto, TipoLineaBase::Cronograma, 'actividades', function (array $items) use ($actividad): array {
            $items[] = [
                'nombre' => $actividad['nombre'],
                'inicio' => $actividad['inicio'],
                'fin' => $actividad['fin'],
                'es_hito' => $actividad['es_hito'],
            ];

            return $items;
        });
    }

    public function quitarActividadCronograma(Usuario $gerente, Proyecto $proyecto, int $indice): LineaBase
    {
        return $this->quitarItemPropuesta($gerente, $proyecto, TipoLineaBase::Cronograma, 'actividades', $indice);
    }

    /**
     * @param  array{concepto: string, monto: float|int|string}  $partida
     */
    public function agregarPartidaCosto(Usuario $gerente, Proyecto $proyecto, array $partida): LineaBase
    {
        return $this->modificarPropuesta($gerente, $proyecto, TipoLineaBase::Costo, 'partidas', function (array $items) use ($partida): array {
            $items[] = [
                'concepto' => $partida['concepto'],
                'monto' => round((float) $partida['monto'], 2),
            ];

            return $items;
        });
    }

    public function quitarPartidaCosto(Usuario $gerente, Proyecto $proyecto, int $indice): LineaBase
    {
        return $this->quitarItemPropuesta($gerente, $proyecto, TipoLineaBase::Costo, 'partidas', $indice);
    }

    /**
     * El Aprobador aprueba las tres líneas base propuestas inicialmente y marca `lineas-base-aprobadas`.
     *
     * @throws AuthorizationException si no es Aprobador del proyecto
     * @throws ValidationException si falta alguna propuesta o ya están todas aprobadas
     */
    public function aprobarTodasLasLineasBase(Usuario $aprobador, Proyecto $proyecto): void
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'linea_base');

        $pendientes = [];
        foreach (TipoLineaBase::cases() as $tipo) {
            if (LineaBase::vigenteDe($proyecto->id, $tipo) !== null) {
                continue;
            }

            $propuesta = $this->propuestaDe($proyecto, $tipo);
            $clave = $this->claveSnapshot($tipo);
            if ($propuesta === null || ($propuesta->snapshot[$clave] ?? []) === []) {
                throw ValidationException::withMessages([
                    'linea_base' => "Falta proponer al menos un elemento en la línea base de {$tipo->etiqueta()} antes de aprobar.",
                ]);
            }

            $pendientes[] = $propuesta;
        }

        if ($pendientes === []) {
            throw ValidationException::withMessages([
                'linea_base' => 'Todas las líneas base ya están aprobadas.',
            ]);
        }

        foreach ($pendientes as $lineaBase) {
            $this->aprobarRegistro($aprobador, $lineaBase);
        }

        $this->fases->sincronizarEntregable($aprobador, $proyecto, Fase::Planificacion, 'lineas-base-aprobadas', true);
    }

    /**
     * El Aprobador aprueba una línea base propuesta concreta; si con ella quedan las tres aprobadas,
     * marca `lineas-base-aprobadas`.
     *
     * @throws AuthorizationException si no es Aprobador del proyecto
     * @throws ValidationException si no hay propuesta pendiente para ese tipo
     */
    public function aprobarLineaBase(Usuario $aprobador, Proyecto $proyecto, TipoLineaBase $tipo): LineaBase
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'linea_base');

        if (LineaBase::vigenteDe($proyecto->id, $tipo) !== null) {
            throw ValidationException::withMessages([
                'linea_base' => "La línea base de {$tipo->etiqueta()} ya fue aprobada.",
            ]);
        }

        $propuesta = $this->propuestaDe($proyecto, $tipo);
        $clave = $this->claveSnapshot($tipo);
        if ($propuesta === null || ($propuesta->snapshot[$clave] ?? []) === []) {
            throw ValidationException::withMessages([
                'linea_base' => "No hay una propuesta con elementos para la línea base de {$tipo->etiqueta()}.",
            ]);
        }

        $this->aprobarRegistro($aprobador, $propuesta);

        if ($this->todasAprobadas($proyecto)) {
            $this->fases->sincronizarEntregable($aprobador, $proyecto, Fase::Planificacion, 'lineas-base-aprobadas', true);
        }

        return $propuesta;
    }

    private function aprobarRegistro(Usuario $aprobador, LineaBase $lineaBase): void
    {
        // Condicional (P-09): solo se aprueba lo que sigue sin aprobar.
        $aprobadas = LineaBase::query()
            ->whereKey($lineaBase->getKey())
            ->whereNull('fecha_aprobacion')
            ->update(['vigente' => true, 'fecha_aprobacion' => $lineaBase->fromDateTime(Carbon::now('UTC'))]);

        if ($aprobadas === 0) {
            throw ValidationException::withMessages(['linea_base' => 'Esta línea base ya estaba aprobada.']);
        }

        $lineaBase->refresh();

        $this->auditoria->registrar(
            AccionAuditoria::AprobacionLineaBase,
            'linea_base',
            $lineaBase->id,
            ['vigente' => false, 'tipo' => $lineaBase->tipo->value, 'version' => $lineaBase->version],
            ['vigente' => true, 'tipo' => $lineaBase->tipo->value, 'version' => $lineaBase->version],
            $aprobador,
        );
    }

    /**
     * @param  Closure(list<array<string, mixed>>): list<array<string, mixed>>  $mutador
     */
    private function modificarPropuesta(
        Usuario $gerente,
        Proyecto $proyecto,
        TipoLineaBase $tipo,
        string $claveSnapshot,
        Closure $mutador,
    ): LineaBase {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarPlanificacionEnCurso($proyecto, 'linea_base');

        if (LineaBase::vigenteDe($proyecto->id, $tipo) !== null) {
            throw ValidationException::withMessages([
                'linea_base' => "La línea base de {$tipo->etiqueta()} ya fue aprobada y solo puede modificarse mediante una solicitud de cambio.",
            ]);
        }

        $lineaBase = $this->propuestaDe($proyecto, $tipo);
        $anterior = $lineaBase?->snapshot;
        /** @var list<array<string, mixed>> $itemsActuales */
        $itemsActuales = $lineaBase->snapshot[$claveSnapshot] ?? [];
        $itemsNuevos = $mutador($itemsActuales);

        /** @var Snapshot $snapshotNuevo */
        $snapshotNuevo = [$claveSnapshot => $itemsNuevos];

        if ($lineaBase === null) {
            $lineaBase = LineaBase::create([
                'proyecto_id' => $proyecto->id,
                'tipo' => $tipo,
                'version' => 1,
                'vigente' => false,
                'fecha_aprobacion' => null,
                'solicitud_cambio_id' => null,
                'snapshot' => $snapshotNuevo,
            ]);
        } else {
            $lineaBase->snapshot = $snapshotNuevo;
            $lineaBase->save();
        }

        $this->auditoria->registrar(
            AccionAuditoria::PropuestaLineaBase,
            'linea_base',
            $lineaBase->id,
            $anterior,
            $snapshotNuevo,
            $gerente,
        );

        return $lineaBase;
    }

    private function quitarItemPropuesta(
        Usuario $gerente,
        Proyecto $proyecto,
        TipoLineaBase $tipo,
        string $claveSnapshot,
        int $indice,
    ): LineaBase {
        return $this->modificarPropuesta($gerente, $proyecto, $tipo, $claveSnapshot, function (array $items) use ($indice): array {
            if (! isset($items[$indice])) {
                throw ValidationException::withMessages([
                    'linea_base' => 'El elemento indicado no existe en la propuesta.',
                ]);
            }

            array_splice($items, $indice, 1);

            return $items;
        });
    }

    private function propuestaDe(Proyecto $proyecto, TipoLineaBase $tipo): ?LineaBase
    {
        return LineaBase::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('tipo', $tipo->value)
            ->whereNull('fecha_aprobacion')
            ->first();
    }

    private function todasAprobadas(Proyecto $proyecto): bool
    {
        foreach (TipoLineaBase::cases() as $tipo) {
            if (LineaBase::vigenteDe($proyecto->id, $tipo) === null) {
                return false;
            }
        }

        return true;
    }

    private function claveSnapshot(TipoLineaBase $tipo): string
    {
        return match ($tipo) {
            TipoLineaBase::Alcance => 'elementos',
            TipoLineaBase::Cronograma => 'actividades',
            TipoLineaBase::Costo => 'partidas',
        };
    }

    private function asegurarPlanificacionEnCurso(Proyecto $proyecto, string $campo): void
    {
        if ($proyecto->fase_actual !== Fase::Planificacion || $proyecto->estado !== EstadoProyecto::EnCurso) {
            throw ValidationException::withMessages([
                $campo => 'El plan, los riesgos y las líneas base iniciales solo se editan mientras el proyecto está en curso en Planificación.',
            ]);
        }
    }
}
