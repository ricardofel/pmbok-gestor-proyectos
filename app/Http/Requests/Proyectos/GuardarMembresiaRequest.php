<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use App\Enums\RolProyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Añadir a una persona al equipo del proyecto (spec 003, FR-015); el servicio comprueba
 * que pueda entrar (FR-016).
 */
final class GuardarMembresiaRequest extends FormRequest
{
    private ?Usuario $persona = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'usuario_id' => ['required', 'string', 'max:40'],
            'rol' => ['required', Rule::enum(RolProyecto::class)],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validador): void {
            if (! $validador->errors()->has('usuario_id') && $this->persona() === null) {
                $validador->errors()->add('usuario_id', 'Elige a una persona de la lista.');
            }
        }];
    }

    public function persona(): ?Usuario
    {
        return $this->persona ??= Usuario::query()->find($this->string('usuario_id')->value());
    }

    public function rolElegido(): RolProyecto
    {
        return $this->enum('rol', RolProyecto::class) ?? RolProyecto::Miembro;
    }
}
