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
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de la fase de Inicio (spec 004, CU-13 a CU-15): acta de constitución,
 * aprobación por el Aprobador y registro de interesados embebidos en el proyecto.
 *
 * @phpstan-import-type Acta from Proyecto
 * @phpstan-import-type Interesado from Proyecto
 */
final class InicioDelProyecto
{
    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly Fases $fases,
    ) {}

    /**
     * Guarda o actualiza el acta de constitución (vuelve a pendiente de aprobación si ya estaba aprobada).
     *
     * @param  array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar: float|int|string, fecha_inicio: string, fecha_fin: string, supuestos: string, restricciones: string}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Inicio en curso
     */
    public function guardarActa(Usuario $gerente, Proyecto $proyecto, array $datos): Proyecto
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarInicioEnCurso($proyecto, 'acta');

        $anterior = $proyecto->acta;
        /** @var Acta $acta */
        $acta = [
            'objetivo' => $datos['objetivo'],
            'justificacion' => $datos['justificacion'],
            'alcance_alto_nivel' => $datos['alcance_alto_nivel'],
            'presupuesto_preliminar' => round((float) $datos['presupuesto_preliminar'], 2),
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'supuestos' => $datos['supuestos'],
            'restricciones' => $datos['restricciones'],
            'aprobada' => false,
            'aprobacion' => null,
        ];

        $proyecto->acta = $acta;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'acta',
            $proyecto->id,
            $anterior,
            $acta,
            $gerente,
        );

        $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Inicio, 'acta-de-constitucion', false);

        return $proyecto;
    }

    /**
     * El Aprobador aprueba el acta y completa el entregable obligatorio `acta-de-constitucion`.
     *
     * @throws AuthorizationException si no es Aprobador del proyecto
     * @throws ValidationException si no hay acta redactada o el proyecto no está en Inicio en curso
     */
    public function aprobarActa(Usuario $aprobador, Proyecto $proyecto, string $comentario): Proyecto
    {
        Gate::forUser($aprobador)->authorize('aprobar', $proyecto);
        $this->asegurarInicioEnCurso($proyecto, 'acta');

        if ($proyecto->acta === null) {
            throw ValidationException::withMessages([
                'acta' => 'Redacta y guarda el acta de constitución antes de aprobarla.',
            ]);
        }

        if ($proyecto->acta['aprobada']) {
            throw ValidationException::withMessages(['acta' => 'El acta de constitución ya está aprobada.']);
        }

        $anterior = $proyecto->acta;
        $acta = $anterior;
        $acta['aprobada'] = true;
        $acta['aprobacion'] = [
            'fecha' => CarbonImmutable::now('UTC')->toIso8601String(),
            'usuario_id' => $aprobador->id,
            'comentario' => $comentario,
        ];

        $proyecto->acta = $acta;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::AprobacionActa,
            'acta',
            $proyecto->id,
            ['aprobada' => $anterior['aprobada']],
            ['aprobada' => true, 'comentario' => $comentario],
            $aprobador,
        );

        $this->fases->sincronizarEntregable($aprobador, $proyecto, Fase::Inicio, 'acta-de-constitucion', true);

        return $proyecto;
    }

    /**
     * @param  array{nombre: string, rol: string, poder: string, interes: string, estrategia: string}  $datos
     * @return Interesado
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Inicio en curso
     */
    public function agregarInteresado(Usuario $gerente, Proyecto $proyecto, array $datos): array
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarInicioEnCurso($proyecto, 'interesados');

        /** @var Interesado $interesado */
        $interesado = [
            'id' => (string) Str::uuid(),
            'nombre' => $datos['nombre'],
            'rol' => $datos['rol'],
            'poder' => $datos['poder'],
            'interes' => $datos['interes'],
            'estrategia' => $datos['estrategia'],
        ];

        $interesados = $proyecto->interesados;
        $interesados[] = $interesado;
        $proyecto->interesados = $interesados;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Alta,
            'interesado',
            $interesado['id'],
            null,
            $interesado,
            $gerente,
        );

        $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Inicio, 'registro-de-interesados', true);

        return $interesado;
    }

    /**
     * @param  array{nombre: string, rol: string, poder: string, interes: string, estrategia: string}  $datos
     *
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Inicio en curso
     */
    public function actualizarInteresado(Usuario $gerente, Proyecto $proyecto, string $interesadoId, array $datos): bool
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarInicioEnCurso($proyecto, 'interesados');

        $interesados = $proyecto->interesados;
        $indice = $this->buscarIndice($interesados, $interesadoId);
        if ($indice === null) {
            return false;
        }

        $anterior = $interesados[$indice];
        $actualizado = [
            'id' => $interesadoId,
            'nombre' => $datos['nombre'],
            'rol' => $datos['rol'],
            'poder' => $datos['poder'],
            'interes' => $datos['interes'],
            'estrategia' => $datos['estrategia'],
        ];

        $interesados[$indice] = $actualizado;
        $proyecto->interesados = $interesados;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'interesado',
            $interesadoId,
            $anterior,
            $actualizado,
            $gerente,
        );

        return true;
    }

    /**
     * @throws AuthorizationException si no es el gerente asignado
     * @throws ValidationException si el proyecto no está en Inicio en curso
     */
    public function quitarInteresado(Usuario $gerente, Proyecto $proyecto, string $interesadoId): bool
    {
        Gate::forUser($gerente)->authorize('update', $proyecto);
        $this->asegurarInicioEnCurso($proyecto, 'interesados');

        $interesados = $proyecto->interesados;
        $indice = $this->buscarIndice($interesados, $interesadoId);
        if ($indice === null) {
            return false;
        }

        $eliminado = $interesados[$indice];
        array_splice($interesados, $indice, 1);
        $proyecto->interesados = $interesados;
        $proyecto->save();

        $this->auditoria->registrar(
            AccionAuditoria::Baja,
            'interesado',
            $interesadoId,
            $eliminado,
            null,
            $gerente,
        );

        if ($proyecto->interesados === []) {
            $this->fases->sincronizarEntregable($gerente, $proyecto, Fase::Inicio, 'registro-de-interesados', false);
        }

        return true;
    }

    /**
     * @param  list<Interesado>  $interesados
     */
    private function buscarIndice(array $interesados, string $interesadoId): ?int
    {
        foreach ($interesados as $indice => $interesado) {
            if ($interesado['id'] === $interesadoId) {
                return $indice;
            }
        }

        return null;
    }

    private function asegurarInicioEnCurso(Proyecto $proyecto, string $campo): void
    {
        if ($proyecto->fase_actual !== Fase::Inicio || $proyecto->estado !== EstadoProyecto::EnCurso) {
            throw ValidationException::withMessages([
                $campo => 'El acta y los interesados solo se editan mientras el proyecto está en curso en la fase Inicio.',
            ]);
        }
    }
}
