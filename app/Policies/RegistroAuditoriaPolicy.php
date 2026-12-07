<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Usuario;

/**
 * La bitácora solo se consulta, y solo el Superadmin (spec 002, FR-021 y FR-026):
 * no hay habilidades para cambiar ni borrar registros.
 */
final class RegistroAuditoriaPolicy
{
    public function viewAny(Usuario $actor): bool
    {
        return $actor->esSuperadmin();
    }
}
