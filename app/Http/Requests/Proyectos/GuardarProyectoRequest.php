<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Alta y edición de un proyecto por el Superadmin (spec 003, FR-001 y FR-003). La ruta
 * ya exige `create` o `administrar`; el servicio comprueba que el gerente sea válido.
 */
final class GuardarProyectoRequest extends FormRequest
{
    private ?Usuario $gerente = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'gerente_id' => ['required', 'string', 'max:40'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validador): void {
            if (! $validador->errors()->has('gerente_id') && $this->gerente() === null) {
                $validador->errors()->add('gerente_id', 'Elige un gerente de la lista.');
            }
        }];
    }

    public function gerente(): ?Usuario
    {
        return $this->gerente ??= Usuario::query()->find($this->string('gerente_id')->value());
    }
}
