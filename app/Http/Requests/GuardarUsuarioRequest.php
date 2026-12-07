<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Rol;
use App\Http\Requests\Concerns\ValidaLosDatosDelUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de un usuario por el Superadmin (spec 002, FR-013 y FR-015). La ruta ya
 * comprueba el permiso con `can:create`.
 */
final class GuardarUsuarioRequest extends FormRequest
{
    use ValidaLosDatosDelUsuario;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->reglasDelUsuario(Rule::unique('usuarios', 'correo'));
    }

    public function rolElegido(): ?Rol
    {
        return Rol::tryFrom($this->string('rol')->value());
    }
}
