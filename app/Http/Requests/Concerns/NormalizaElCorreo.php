<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\Usuario;

/**
 * Guarda y busca el correo siempre igual: en minúsculas y sin espacios alrededor
 * (spec 002, casos límite; research R3).
 */
trait NormalizaElCorreo
{
    protected function prepareForValidation(): void
    {
        $correo = $this->input('correo');

        if (is_string($correo)) {
            $this->merge(['correo' => Usuario::normalizarCorreo($correo)]);
        }
    }
}
