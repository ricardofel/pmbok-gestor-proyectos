<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use App\Enums\RolProyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambiar el papel de una persona del equipo (spec 003, FR-015).
 */
final class CambiarPapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['rol' => ['required', Rule::enum(RolProyecto::class)]];
    }

    public function rolElegido(): RolProyecto
    {
        return $this->enum('rol', RolProyecto::class) ?? RolProyecto::Miembro;
    }
}
