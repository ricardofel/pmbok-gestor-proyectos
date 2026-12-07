<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\RolProyecto;
use App\Models\Proyecto;
use App\Models\Usuario;

/**
 * Matriz de permisos por proyecto de ADR-003 (spec 002, contrato rutas-y-permisos).
 * Sin before(): el Superadmin solo ve (DE-01), aunque tenga una membresía o figure como gerente. Las specs 004 a 009 proponen con
 * `update` y aprueban con `aprobar`.
 */
final class ProyectoPolicy
{
    public function view(Usuario $usuario, Proyecto $proyecto): bool
    {
        return $usuario->esSuperadmin()
            || $proyecto->esGerente($usuario)
            || $proyecto->rolDe($usuario) !== null;
    }

    public function update(Usuario $usuario, Proyecto $proyecto): bool
    {
        return ! $usuario->esSuperadmin() && $proyecto->esGerente($usuario);
    }

    /**
     * Nadie aprueba lo que propone: el gerente asignado no aprueba ni con una
     * membresía de Aprobador en su propio proyecto (FR-019).
     */
    public function aprobar(Usuario $usuario, Proyecto $proyecto): bool
    {
        return ! $usuario->esSuperadmin()
            && ! $proyecto->esGerente($usuario)
            && $proyecto->rolDe($usuario) === RolProyecto::Aprobador;
    }
}
