<?php

declare(strict_types=1);

namespace App\Http\Requests\Planificacion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de un riesgo (spec 004, CU-17).
 */
final class GuardarRiesgoRequest extends FormRequest
{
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
            'descripcion' => ['required', 'string', 'max:500'],
            'probabilidad' => ['required', 'integer', 'min:1', 'max:5'],
            'impacto' => ['required', 'integer', 'min:1', 'max:5'],
            'respuesta' => ['required', 'string', 'max:500'],
            'responsable' => ['required', 'string', 'max:120'],
            'disparadores' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array{descripcion: string, probabilidad: int, impacto: int, respuesta: string, responsable: string, disparadores: string|null}
     */
    public function datos(): array
    {
        $disparadores = $this->string('disparadores')->trim()->value();

        return [
            'descripcion' => $this->string('descripcion')->trim()->value(),
            'probabilidad' => $this->integer('probabilidad'),
            'impacto' => $this->integer('impacto'),
            'respuesta' => $this->string('respuesta')->trim()->value(),
            'responsable' => $this->string('responsable')->trim()->value(),
            'disparadores' => $disparadores === '' ? null : $disparadores,
        ];
    }
}
