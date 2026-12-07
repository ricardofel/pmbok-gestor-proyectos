<?php

declare(strict_types=1);

namespace App\Http\Requests\Planificacion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Elemento de la EDT / backlog en la línea base de alcance (spec 004, CU-16).
 */
final class GuardarElementoAlcanceRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:160'],
            'tipo' => ['required', 'string', 'max:80'],
            'prioridad' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array{nombre: string, tipo: string, prioridad: int}
     */
    public function datos(): array
    {
        return [
            'nombre' => $this->string('nombre')->trim()->value(),
            'tipo' => $this->string('tipo')->trim()->value(),
            'prioridad' => $this->integer('prioridad'),
        ];
    }
}
