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
    /**
     * Cualquiera con sesión abre el portafolio; el listado solo trae lo que puede ver.
     */
    public function viewAny(Usuario $usuario): bool
    {
        return true;
    }

    /**
     * Registrar proyectos y asignar su gerente es del Superadmin (CU-07, CU-08).
     */
    public function create(Usuario $usuario): bool
    {
        return $usuario->esSuperadmin();
    }

    /**
     * Cambiar el nombre o el gerente: el Superadmin, si el proyecto no está archivado.
     */
    public function administrar(Usuario $usuario, Proyecto $proyecto): bool
    {
        return $usuario->esSuperadmin() && ! $proyecto->estaArchivado();
    }

    public function view(Usuario $usuario, Proyecto $proyecto): bool
    {
        return $usuario->esSuperadmin()
            || $proyecto->esGerente($usuario)
            || $proyecto->rolDe($usuario) !== null;
    }

    public function update(Usuario $usuario, Proyecto $proyecto): bool
    {
        return ! $usuario->esSuperadmin()
            && $proyecto->esGerente($usuario)
            && ! $proyecto->estaArchivado();
    }

    /**
     * Nadie aprueba lo que propone: el gerente asignado no aprueba ni con una
     * membresía de Aprobador en su propio proyecto (FR-019).
     */
    public function aprobar(Usuario $usuario, Proyecto $proyecto): bool
    {
        return ! $usuario->esSuperadmin()
            && ! $proyecto->esGerente($usuario)
            && ! $proyecto->estaArchivado()
            && $proyecto->rolDe($usuario) === RolProyecto::Aprobador;
    }

    /**
     * CMI del proyecto (spec 005, CU-30): el gerente asignado y el Superadmin en
     * lectura (DE-08), también con el proyecto archivado. ESC-02 deniega al resto.
     */
    public function verCmi(Usuario $usuario, Proyecto $proyecto): bool
    {
        return $usuario->esSuperadmin() || $proyecto->esGerente($usuario);
    }
}
