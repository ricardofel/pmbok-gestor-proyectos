<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Usuario;

/**
 * Gestión de usuarios: solo el Superadmin (spec 002, FR-021). Nunca sobre sí mismo
 * para cambiarse el rol o darse de baja, para no dejar el sistema sin Superadmin (FR-016).
 */
final class UsuarioPolicy
{
    public function viewAny(Usuario $actor): bool
    {
        return $actor->esSuperadmin();
    }

    public function create(Usuario $actor): bool
    {
        return $actor->esSuperadmin();
    }

    public function update(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esSuperadmin();
    }

    public function cambiarRol(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esSuperadmin() && ! $actor->is($usuario);
    }

    public function desactivar(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esSuperadmin() && ! $actor->is($usuario);
    }

    public function reactivar(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esSuperadmin();
    }
}
