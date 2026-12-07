<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Rol;
use App\Http\Requests\Concerns\ValidaLosDatosDelUsuario;
use App\Models\Usuario;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

/**
 * Edición de un usuario por el Superadmin (spec 002, FR-014 a FR-016). La ruta ya
 * comprueba el permiso con `can:update`; aquí se impide cambiarse el propio rol.
 */
final class ActualizarUsuarioRequest extends FormRequest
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
        return $this->reglasDelUsuario(Rule::unique('usuarios', 'correo')->ignore($this->usuario()));
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validador): void {
                $cambiaElRol = $this->rolElegido() !== $this->usuario()->rol;

                if ($cambiaElRol && $this->user()?->cannot('cambiarRol', $this->usuario())) {
                    $validador->errors()->add('rol', 'No puedes cambiar tu propio rol.');
                }
            },
        ];
    }

    /**
     * El rol que pide el formulario; si no trae el campo (edición de uno mismo), el actual.
     */
    public function rolElegido(): ?Rol
    {
        if (! $this->has('rol')) {
            return $this->usuario()->rol;
        }

        return Rol::tryFrom($this->string('rol')->value());
    }

    private function usuario(): Usuario
    {
        $usuario = $this->route('usuario');

        if (! $usuario instanceof Usuario) {
            throw new LogicException('La ruta de edición debe recibir un usuario.');
        }

        return $usuario;
    }
}
