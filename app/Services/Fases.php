<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Motor de fases (componente `svc-fases`, ADR-004, RQ-03): el gerente completa los
 * entregables obligatorios y propone el avance; un Aprobador lo aprueba o lo rechaza.
 * Lo reutilizan las specs 004 a 009 (contrato rutas-y-permisos de la spec 003).
 *
 * @phpstan-import-type DatosDeFase from Proyecto
 * @phpstan-import-type EntregableObligatorio from Proyecto
 */
final class Fases
{
    /**
     * Entregables obligatorios que marcan solas las pantallas de cada fase (specs 004, 007 y
     * 009): el gerente no los marca a mano, para que no se salten sus reglas.
     */
    public const ENTREGABLES_AUTOMATICOS = [
        'acta-de-constitucion', 'registro-de-interesados',
        'plan-del-proyecto', 'matriz-raci', 'registro-de-riesgos', 'lineas-base-aprobadas',
        'registro-de-horas-y-costos', 'entregables-presentados-al-cliente',
        'corte-de-valor-ganado', 'solicitudes-de-cambio-resueltas',
        'conformidad-del-cliente', 'lecciones-aprendidas', 'informe-final',
    ];

    private const CAMBIO_SIMULTANEO = 'El proyecto ha cambiado mientras tanto. Recarga la página y vuelve a intentarlo.';

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly PlantillasDeFase $plantillas,
    ) {}

    /**
     * Las 5 fases de un proyecto nuevo, con Inicio empezada y sus entregables (FR-002).
     *
     * @return list<DatosDeFase>
     */
    public function fasesIniciales(): array
    {
        $fases = array_map(fn (Fase $fase): array => [
            'fase' => $fase->value,
            'fecha_inicio' => null,
            'completada' => false,
            'entregables' => [],
            'propuesta' => null,
            'aprobaciones' => [],
        ], Fase::cases());

        return $this->empezar($fases, Fase::Inicio);
    }

    /**
     * Marca un entregable de la fase actual como completado o pendiente (FR-008). No
     * comprueba permisos: la ruta del gerente exige `update`, y las specs de fase lo
     * llaman cuando se aprueba su entregable (por ejemplo, el acta en la 004).
     *
     * @throws ValidationException si el proyecto no está en curso o la fase no tiene esa clave
     */
    public function marcarEntregable(?Usuario $autor, Proyecto $proyecto, string $clave, bool $completado): void
    {
        $this->asegurarEnCurso($proyecto);

        $fases = $proyecto->fases;
        $posicion = $proyecto->fase_actual->posicion();
        $indice = array_search($clave, array_column($fases[$posicion]['entregables'], 'clave'), true);

        if ($indice === false) {
            throw ValidationException::withMessages(['entregables' => 'La fase actual no tiene ese entregable obligatorio.']);
        }

        $entregable = $fases[$posicion]['entregables'][$indice];

        if ($entregable['completado'] === $completado) {
            return;
        }

        $fases[$posicion]['entregables'][$indice]['completado'] = $completado;
        $this->guardarSi($proyecto, EstadoProyecto::EnCurso, ['fases' => $fases]);

        $this->auditoria->registrar(
            $completado ? AccionAuditoria::EntregableCompletado : AccionAuditoria::EntregablePendiente,
            'proyecto',
            $proyecto->id,
            ['fase' => $proyecto->fase_actual->value, 'entregable' => $entregable['nombre'], 'completado' => ! $completado],
            ['fase' => $proyecto->fase_actual->value, 'entregable' => $entregable['nombre'], 'completado' => $completado],
            $autor,
        );
    }

    /**
     * Marca o desmarca un entregable obligatorio solo si el proyecto está en curso en la
     * fase esperada y la plantilla conserva esa clave (útil cuando el Superadmin editó la plantilla).
     */
    public function sincronizarEntregable(?Usuario $autor, Proyecto $proyecto, Fase $faseEsperada, string $clave, bool $completado): void
    {
        if ($proyecto->estado !== EstadoProyecto::EnCurso || $proyecto->fase_actual !== $faseEsperada) {
            return;
        }

        $claves = array_column($proyecto->faseEnCurso()['entregables'], 'clave');
        if (! in_array($clave, $claves, true)) {
            return;
        }

        $this->marcarEntregable($autor, $proyecto, $clave, $completado);
    }

    /**
     * El gerente propone pasar a la siguiente fase (CU-10, FR-009).
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si faltan entregables o no hay Aprobador activo
     */
    public function proponerAvance(Usuario $gerente, Proyecto $proyecto, ?string $comentario): void
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarEnCurso($proyecto);
        $this->asegurarSinPendientes($proyecto);

        if (! $proyecto->tieneAprobadorActivo()) {
            throw ValidationException::withMessages([
                'avance' => 'Asigna al menos un Aprobador al proyecto antes de proponer el avance.',
            ]);
        }

        $fases = $proyecto->fases;
        $fases[$proyecto->fase_actual->posicion()]['propuesta'] = [
            'fecha' => $this->ahora(),
            'usuario_id' => $gerente->id,
            'comentario' => $comentario,
        ];

        $this->guardarSi($proyecto, EstadoProyecto::EnCurso, [
            'fases' => $fases,
            'estado' => EstadoProyecto::PendienteAprobacion->value,
        ]);

        $this->auditoria->registrar(
            AccionAuditoria::PropuestaAvance,
            'proyecto',
            $proyecto->id,
            ['fase_actual' => $proyecto->fase_actual->value, 'estado' => EstadoProyecto::EnCurso->value],
            ['estado' => EstadoProyecto::PendienteAprobacion->value, 'comentario' => $comentario],
            $gerente,
        );
    }

    /**
     * El Aprobador aprueba: la fase queda completada y empieza la siguiente, o el
     * proyecto se archiva si era el Cierre (CU-12, FR-010 a FR-012).
     *
     * @throws AuthorizationException si no es Aprobador del proyecto
     * @throws ValidationException si no hay propuesta o faltan entregables
     */
    public function aprobarAvance(Usuario $aprobador, Proyecto $proyecto, string $comentario): void
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        $this->asegurarPendiente($proyecto);
        $this->asegurarSinPendientes($proyecto);

        $faseAprobada = $proyecto->fase_actual;
        $siguiente = $faseAprobada->siguiente();
        $fases = $this->conDecision($proyecto, $aprobador, $comentario, true);
        $fases[$faseAprobada->posicion()]['completada'] = true;

        $cambios = $siguiente === null
            ? ['fases' => $fases, 'estado' => EstadoProyecto::Archivado->value]
            : ['fases' => $this->empezar($fases, $siguiente), 'fase_actual' => $siguiente->value, 'estado' => EstadoProyecto::EnCurso->value];

        $this->guardarSi($proyecto, EstadoProyecto::PendienteAprobacion, $cambios);

        $this->auditoria->registrar(
            AccionAuditoria::AprobacionAvance,
            'proyecto',
            $proyecto->id,
            ['fase_actual' => $faseAprobada->value, 'estado' => EstadoProyecto::PendienteAprobacion->value],
            ['fase_actual' => $proyecto->fase_actual->value, 'estado' => $proyecto->estado->value, 'comentario' => $comentario],
            $aprobador,
        );
    }

    /**
     * El Aprobador rechaza: el proyecto sigue en la misma fase, en curso (FR-010, FR-011).
     *
     * @throws AuthorizationException si no es Aprobador del proyecto
     * @throws ValidationException si no hay propuesta pendiente
     */
    public function rechazarAvance(Usuario $aprobador, Proyecto $proyecto, string $comentario): void
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        $this->asegurarPendiente($proyecto);

        $this->guardarSi($proyecto, EstadoProyecto::PendienteAprobacion, [
            'fases' => $this->conDecision($proyecto, $aprobador, $comentario, false),
            'estado' => EstadoProyecto::EnCurso->value,
        ]);

        $this->auditoria->registrar(
            AccionAuditoria::RechazoAvance,
            'proyecto',
            $proyecto->id,
            ['fase_actual' => $proyecto->fase_actual->value, 'estado' => EstadoProyecto::PendienteAprobacion->value],
            ['estado' => EstadoProyecto::EnCurso->value, 'comentario' => $comentario],
            $aprobador,
        );
    }

    /**
     * @param  list<DatosDeFase>  $fases
     * @return list<DatosDeFase>
     */
    private function empezar(array $fases, Fase $fase): array
    {
        $fases[$fase->posicion()]['fecha_inicio'] = $this->ahora();
        $fases[$fase->posicion()]['entregables'] = array_map(
            fn (array $entregable): array => [...$entregable, 'completado' => false],
            $this->plantillas->entregablesDe($fase),
        );

        return $fases;
    }

    /**
     * Las fases con la decisión añadida a la fase actual y sin propuesta pendiente.
     *
     * @return list<DatosDeFase>
     */
    private function conDecision(Proyecto $proyecto, Usuario $aprobador, string $comentario, bool $aprobada): array
    {
        $fases = $proyecto->fases;
        $posicion = $proyecto->fase_actual->posicion();
        $fases[$posicion]['aprobaciones'][] = [
            'fecha' => $this->ahora(),
            'usuario_id' => $aprobador->id,
            'comentario' => $comentario,
            'aprobada' => $aprobada,
        ];
        $fases[$posicion]['propuesta'] = null;

        return $fases;
    }

    /**
     * Guarda solo si el proyecto sigue en la versión, el estado y la fase que se
     * leyeron, y sube la versión: sin transacciones (P-09), así no se aplica una
     * decisión sobre una propuesta distinta de la leída (FR-014) ni se pisa un cambio
     * hecho mientras tanto desde otra pestaña.
     *
     * @param  array<string, mixed>  $cambios
     *
     * @throws ValidationException si otra persona cambió el proyecto antes
     */
    private function guardarSi(Proyecto $proyecto, EstadoProyecto $estadoLeido, array $cambios): void
    {
        $actualizados = Proyecto::query()
            ->whereKey($proyecto->getKey())
            ->where('estado', $estadoLeido->value)
            ->where('fase_actual', $proyecto->fase_actual->value)
            ->where('version', $proyecto->version)
            ->update([...$cambios, 'version' => ($proyecto->version ?? 0) + 1]);

        if ($actualizados === 0) {
            throw ValidationException::withMessages(['avance' => self::CAMBIO_SIMULTANEO]);
        }

        $proyecto->refresh();
    }

    private function asegurarEnCurso(Proyecto $proyecto): void
    {
        $mensaje = match ($proyecto->estado) {
            EstadoProyecto::EnCurso => null,
            EstadoProyecto::PendienteAprobacion => 'El avance espera la decisión del Aprobador: mientras tanto no se pueden cambiar los entregables ni volver a proponer.',
            EstadoProyecto::Archivado => 'El proyecto está archivado y ya no admite cambios.',
        };

        if ($mensaje !== null) {
            throw ValidationException::withMessages(['avance' => $mensaje]);
        }
    }

    private function asegurarPendiente(Proyecto $proyecto): void
    {
        if ($proyecto->estado !== EstadoProyecto::PendienteAprobacion) {
            throw ValidationException::withMessages(['avance' => 'No hay ninguna propuesta de avance pendiente.']);
        }
    }

    private function asegurarSinPendientes(Proyecto $proyecto): void
    {
        $pendientes = array_column($proyecto->entregablesPendientes(), 'nombre');

        if ($pendientes !== []) {
            throw ValidationException::withMessages([
                'avance' => 'Faltan entregables obligatorios: '.implode(', ', $pendientes).'.',
            ]);
        }
    }

    private function ahora(): string
    {
        return CarbonImmutable::now('UTC')->toIso8601String();
    }
}
