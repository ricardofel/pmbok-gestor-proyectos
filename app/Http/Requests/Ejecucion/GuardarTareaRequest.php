<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de una tarea (spec 007, FR-003). Que el responsable sea del equipo lo comprueba `Tareas`.
 */
final class GuardarTareaRequest extends FormRequest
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
        return [
            'titulo' => ['required', 'string', 'max:200'],
            'responsable_id' => ['nullable', 'string'],
            'fecha_inicio' => ['nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('fecha_inicio'), ['after_or_equal:fecha_inicio'])],
        ];
    }

    /**
     * @return array{titulo: string, responsable_id: string|null, fecha_inicio: string|null, fecha_fin: string|null}
     */
    public function datos(): array
    {
        return [
            'titulo' => $this->string('titulo')->trim()->value(),
            'responsable_id' => $this->opcional('responsable_id'),
            'fecha_inicio' => $this->opcional('fecha_inicio'),
            'fecha_fin' => $this->opcional('fecha_fin'),
        ];
    }

    private function opcional(string $campo): ?string
    {
        return $this->filled($campo) ? $this->string($campo)->value() : null;
    }
}
