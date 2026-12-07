<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoProyecto;
use App\Enums\RolProyecto;
use App\Models\Membresia;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Equipo del proyecto: Aprobadores y Miembros que asigna el gerente (spec 003, CU-39,
 * FR-015 a FR-017). La ruta exige `update`, que ya excluye los proyectos archivados.
 */
final class EquipoDelProyecto
{
    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * @return Collection<int, Membresia>
     */
    public function miembros(Proyecto $proyecto): Collection
    {
        return $proyecto->membresias()->with('usuario')->get()
            ->sortBy(fn (Membresia $membresia): string => $membresia->usuario->nombre ?? '')
            ->values();
    }

    /**
     * Personas que se pueden añadir: activas, sin rol de Superadmin, que no son el
     * gerente y que aún no están en el equipo (FR-016).
     *
     * @return Collection<int, Usuario>
     */
    public function candidatos(Proyecto $proyecto): Collection
    {
        $yaEstan = $proyecto->membresias()->pluck('usuario_id')->all();

        return Usuario::query()
            ->where('activo', true)
            ->get()
            ->reject(fn (Usuario $usuario): bool => ! $this->puedeEntrar($proyecto, $usuario) || in_array($usuario->id, $yaEstan, true))
            ->sortBy('nombre')
            ->values();
    }

    /**
     * @throws ValidationException si la persona no puede formar parte del equipo
     */
    public function agregar(Usuario $autor, Proyecto $proyecto, Usuario $persona, RolProyecto $rol): Membresia
    {
        if (! $this->puedeEntrar($proyecto, $persona)) {
            throw ValidationException::withMessages([
                'usuario_id' => 'Solo se puede añadir a una persona activa que no sea Superadmin ni el gerente del proyecto.',
            ]);
        }

        if ($proyecto->rolDe($persona) !== null) {
            throw ValidationException::withMessages(['usuario_id' => 'Esa persona ya está en el equipo.']);
        }

        $membresia = Membresia::create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $persona->id,
            'rol' => $rol,
            'desde' => now(),
        ]);

        $this->auditoria->registrar(AccionAuditoria::Alta, 'membresia', $membresia->id, null, $this->datos($membresia), $autor);

        return $membresia;
    }

    public function cambiarRol(Usuario $autor, Membresia $membresia, RolProyecto $rol): void
    {
        $anterior = $membresia->rol;

        if ($anterior === $rol) {
            return;
        }

        $this->asegurarQueQuedaAprobador($membresia);

        $membresia->update(['rol' => $rol]);

        $this->auditoria->registrar(AccionAuditoria::CambioRol, 'membresia', $membresia->id, ['rol' => $anterior->value], ['rol' => $rol->value], $autor);
    }

    public function quitar(Usuario $autor, Membresia $membresia): void
    {
        $this->asegurarQueQuedaAprobador($membresia);
        $datos = $this->datos($membresia);
        $membresia->delete();

        $this->auditoria->registrar(AccionAuditoria::Baja, 'membresia', $membresia->id, $datos, null, $autor);
    }

    /**
     * Con un avance pendiente, el proyecto no se queda sin quien lo decida.
     *
     * @throws ValidationException si es el último Aprobador activo y hay una propuesta pendiente
     */
    private function asegurarQueQuedaAprobador(Membresia $membresia): void
    {
        $proyecto = $membresia->proyecto;

        if ($membresia->rol !== RolProyecto::Aprobador
            || $proyecto?->estado !== EstadoProyecto::PendienteAprobacion
            || $proyecto->tieneAprobadorActivo($membresia->usuario_id)) {
            return;
        }

        throw ValidationException::withMessages([
            'usuario_id' => 'El avance espera la decisión de un Aprobador: añade otro Aprobador antes de quitar a este.',
        ]);
    }

    private function puedeEntrar(Proyecto $proyecto, Usuario $persona): bool
    {
        return $persona->activo && ! $persona->esSuperadmin() && ! $proyecto->esGerente($persona);
    }

    /**
     * @return array{proyecto_id: string, usuario_id: string, rol: string}
     */
    private function datos(Membresia $membresia): array
    {
        return [
            'proyecto_id' => $membresia->proyecto_id,
            'usuario_id' => $membresia->usuario_id,
            'rol' => $membresia->rol->value,
        ];
    }
}
