<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Enums\Rol;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas comunes del alta y la edición de usuarios (spec 002, data-model.md `Usuario.*`).
 */
trait ValidaLosDatosDelUsuario
{
    use NormalizaElCorreo;

    /**
     * @return array<string, list<mixed>>
     */
    protected function reglasDelUsuario(Unique $correoUnico): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'correo' => ['required', 'string', 'email', 'max:254', $correoUnico],
            'rol' => ['nullable', Rule::enum(Rol::class)],
        ];
    }
}
