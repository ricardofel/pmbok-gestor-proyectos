<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoEntregable;
use App\Enums\EstadoProyecto;
use App\Enums\EstadoSolicitudCambio;
use App\Enums\Fase;
use App\Enums\TipoLineaBase;
use App\Models\CorteValorGanado;
use App\Models\Entregable;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de la fase de Cierre (spec 009, CU-28 y CU-29): verificación de conformidad,
 * lecciones aprendidas, informe final frente a líneas base y EVM, y archivo del proyecto.
 *
 * @phpstan-import-type InformeFinal from Proyecto
 */
final class CierreDelProyecto
{
    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly Fases $fases,
    ) {}

    /**
     * Comprueba si todos los entregables están aceptados y no hay cambios pendientes.
     *
     * @return array{total_entregables: int, entregables_aceptados: int, entregables_pendientes: list<Entregable>, cambios_pendientes: int, listo: bool}
     */
    public function verificarPrecondiciones(Proyecto $proyecto): array
    {
        $entregables = $proyecto->entregables()->get();
        /** @var list<Entregable> $noAceptados */
        $noAceptados = $entregables
            ->filter(fn (Entregable $e): bool => $e->estado !== EstadoEntregable::Aceptado)
            ->values()
            ->all();

        $cambiosPendientes = $proyecto->solicitudesCambio()
            ->where('estado', EstadoSolicitudCambio::Propuesta->value)
            ->count();

        return [
            'total_entregables' => $entregables->count(),
            'entregables_aceptados' => $entregables->count() - count($noAceptados),
            'entregables_pendientes' => $noAceptados,
            'cambios_pendientes' => $cambiosPendientes,
            'listo' => $noAceptados === [] && $cambiosPendientes === 0,
        ];
    }

    /**
     * Datos reales frente a las líneas base vigentes y último corte EVM para apoyar el informe final.
     *
     * @return array{
     *     alcance_elementos: int,
     *     cronograma_actividades: int,
     *     bac: float|null,
     *     corte: CorteValorGanado|null,
     *     criterios_calidad: list<string>,
     * }
     */
    public function resumenFrenteALineaBase(Proyecto $proyecto): array
    {
        $alcance = LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Alcance);
        $cronograma = LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Cronograma);
        $costo = LineaBase::vigenteDe($proyecto->id, TipoLineaBase::Costo);

        /** @var CorteValorGanado|null $corte */
        $corte = $proyecto->cortesValorGanado()->orderByDesc('fecha_corte')->orderByDesc('id')->first();

        return [
            'alcance_elementos' => count($alcance->snapshot['elementos'] ?? []),
            'cronograma_actividades' => count($cronograma->snapshot['actividades'] ?? []),
            'bac' => $costo?->montoTotal(),
            'corte' => $corte,
            'criterios_calidad' => $proyecto->plan['criterios_calidad'] ?? [],
        ];
    }

    /**
     * Confirma que todos los entregables fueron aceptados y no hay cambios pendientes,
     * marcando el entregable obligatorio `conformidad-del-cliente`.
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Cierre o faltan precondiciones
     */
    public function confirmarConformidad(Usuario $gerente, Proyecto $proyecto): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarCierreEnCurso($proyecto, 'cierre');
        $this->asegurarPrecondicionesParaCerrar($proyecto);

        $this->sincronizarEntregable($gerente, $proyecto, 'conformidad-del-cliente', true);

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'cierre',
            $proyecto->id,
            null,
            ['conformidad_confirmada' => true],
            $gerente,
        );
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Cierre en curso
     */
    public function registrarLeccion(Usuario $gerente, Proyecto $proyecto, string $descripcion): LeccionAprendida
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarCierreEnCurso($proyecto, 'lecciones');

        $leccion = LeccionAprendida::create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $gerente->id,
            'fase' => $proyecto->fase_actual,
            'descripcion' => $descripcion,
            'fecha' => CarbonImmutable::today(),
        ]);

        $this->auditoria->registrar(
            AccionAuditoria::Alta,
            'leccion',
            $leccion->id,
            null,
            ['proyecto_id' => $proyecto->id, 'descripcion' => $descripcion],
            $gerente,
        );

        $this->sincronizarEntregable($gerente, $proyecto, 'lecciones-aprendidas', true);

        return $leccion;
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Cierre en curso
     */
    public function quitarLeccion(Usuario $gerente, Proyecto $proyecto, LeccionAprendida $leccion): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarCierreEnCurso($proyecto, 'lecciones');

        $anterior = ['proyecto_id' => $proyecto->id, 'descripcion' => $leccion->descripcion];
        $leccionId = $leccion->id;
        $leccion->delete();

        $this->auditoria->registrar(
            AccionAuditoria::Baja,
            'leccion',
            $leccionId,
            $anterior,
            null,
            $gerente,
        );

        if ($proyecto->lecciones()->count() === 0) {
            $this->sincronizarEntregable($gerente, $proyecto, 'lecciones-aprendidas', false);
        }
    }

    /**
     * @param  array{comparacion_alcance: string, comparacion_plazo: string, comparacion_costo: string, comparacion_calidad: string}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Cierre en curso
     */
    public function guardarInformeFinal(Usuario $gerente, Proyecto $proyecto, array $datos): Proyecto
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarCierreEnCurso($proyecto, 'informe');

        $anterior = $proyecto->informe_final;
        /** @var InformeFinal $informe */
        $informe = [
            'comparacion_alcance' => $datos['comparacion_alcance'],
            'comparacion_plazo' => $datos['comparacion_plazo'],
            'comparacion_costo' => $datos['comparacion_costo'],
            'comparacion_calidad' => $datos['comparacion_calidad'],
            'fecha' => CarbonImmutable::now('UTC')->toIso8601String(),
        ];

        $proyecto->informe_final = $informe;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'informe_final',
            $proyecto->id,
            $anterior,
            $informe,
            $gerente,
        );

        $this->sincronizarEntregable($gerente, $proyecto, 'informe-final', true);

        return $proyecto;
    }

    /**
     * Verifica precondiciones de entregables y cambios y propone el cierre formal en el motor de fases.
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si hay entregables sin aceptar, cambios pendientes o faltan obligatorios
     */
    public function proponerCierre(Usuario $gerente, Proyecto $proyecto, ?string $comentario): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarCierreEnCurso($proyecto, 'cierre');
        $this->asegurarPrecondicionesParaCerrar($proyecto);

        $this->fases->proponerAvance($gerente, $proyecto, $comentario);
    }

    /**
     * El Aprobador aprueba el cierre formal y archiva el proyecto en solo lectura.
     *
     * @throws AuthorizationException si no es Aprobador del proyecto
     * @throws ValidationException si hay entregables sin aceptar o cambios pendientes
     */
    public function aprobarCierre(Usuario $aprobador, Proyecto $proyecto, string $comentario): void
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        if ($proyecto->fase_actual !== Fase::Cierre) {
            throw ValidationException::withMessages([
                'cierre' => 'El proyecto no está en la fase Cierre.',
            ]);
        }

        $this->asegurarPrecondicionesParaCerrar($proyecto);
        $this->fases->aprobarAvance($aprobador, $proyecto, $comentario);
    }

    private function asegurarPrecondicionesParaCerrar(Proyecto $proyecto): void
    {
        $estado = $this->verificarPrecondiciones($proyecto);

        if ($estado['entregables_pendientes'] !== []) {
            $nombres = implode(', ', array_map(fn (Entregable $e): string => $e->nombre, $estado['entregables_pendientes']));

            throw ValidationException::withMessages([
                'cierre' => "No se puede cerrar con entregables sin aceptar: {$nombres}.",
            ]);
        }

        if ($estado['cambios_pendientes'] > 0) {
            throw ValidationException::withMessages([
                'cierre' => 'No se puede cerrar mientras existan solicitudes de cambio pendientes de resolver.',
            ]);
        }
    }

    private function asegurarCierreEnCurso(Proyecto $proyecto, string $campo): void
    {
        if ($proyecto->fase_actual !== Fase::Cierre || $proyecto->estado !== EstadoProyecto::EnCurso) {
            throw ValidationException::withMessages([
                $campo => 'El cierre solo puede gestionarse mientras el proyecto está en curso en la fase Cierre.',
            ]);
        }
    }

    private function sincronizarEntregable(Usuario $autor, Proyecto $proyecto, string $clave, bool $completado): void
    {
        if ($proyecto->estado !== EstadoProyecto::EnCurso || $proyecto->fase_actual !== Fase::Cierre) {
            return;
        }

        $claves = array_column($proyecto->faseEnCurso()['entregables'], 'clave');
        if (! in_array($clave, $claves, true)) {
            return;
        }

        $this->fases->marcarEntregable($autor, $proyecto, $clave, $completado);
    }
}
