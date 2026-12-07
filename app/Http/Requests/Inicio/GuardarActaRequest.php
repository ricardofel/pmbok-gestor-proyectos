<?php

declare(strict_types=1);

namespace App\Http\Requests\Inicio;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Elaboración o actualización del acta de constitución (spec 004, CU-13).
 */
final class GuardarActaRequest extends FormRequest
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
            'objetivo' => ['required', 'string', 'max:1000'],
            'justificacion' => ['required', 'string', 'max:1000'],
            'alcance_alto_nivel' => ['required', 'string', 'max:2000'],
            'presupuesto_preliminar' => ['required', 'numeric', 'gt:0'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'supuestos' => ['required', 'string', 'max:1000'],
            'restricciones' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar: float, fecha_inicio: string, fecha_fin: string, supuestos: string, restricciones: string}
     */
    public function datos(): array
    {
        return [
            'objetivo' => $this->string('objetivo')->trim()->value(),
            'justificacion' => $this->string('justificacion')->trim()->value(),
            'alcance_alto_nivel' => $this->string('alcance_alto_nivel')->trim()->value(),
            'presupuesto_preliminar' => (float) $this->input('presupuesto_preliminar'),
            'fecha_inicio' => $this->string('fecha_inicio')->value(),
            'fecha_fin' => $this->string('fecha_fin')->value(),
            'supuestos' => $this->string('supuestos')->trim()->value(),
            'restricciones' => $this->string('restricciones')->trim()->value(),
        ];
    }
}
