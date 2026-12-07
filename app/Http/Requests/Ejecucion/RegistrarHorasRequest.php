<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Horas trabajadas y costo real de una tarea (spec 007, FR-005).
 */
final class RegistrarHorasRequest extends FormRequest
{
    private const HORAS_POR_DIA = 24;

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
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'horas' => ['required', 'numeric', 'gt:0', 'max:'.self::HORAS_POR_DIA],
            'costo' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array{fecha: string, horas: float, costo: float}
     */
    public function datos(): array
    {
        return [
            'fecha' => $this->string('fecha')->value(),
            'horas' => $this->float('horas'),
            'costo' => $this->float('costo'),
        ];
    }
}
