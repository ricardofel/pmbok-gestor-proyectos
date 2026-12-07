<?php

declare(strict_types=1);

namespace App\Http\Requests\Planificacion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Actividad o hito de la línea base de cronograma (spec 004, CU-16).
 */
final class GuardarActividadCronogramaRequest extends FormRequest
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
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'es_hito' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{nombre: string, inicio: string, fin: string, es_hito: bool}
     */
    public function datos(): array
    {
        return [
            'nombre' => $this->string('nombre')->trim()->value(),
            'inicio' => $this->string('inicio')->value(),
            'fin' => $this->string('fin')->value(),
            'es_hito' => $this->boolean('es_hito'),
        ];
    }
}
