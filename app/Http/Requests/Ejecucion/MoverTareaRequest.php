<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use App\Enums\EstadoTarea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mover una tarea de columna en el Kanban (spec 007, FR-004).
 */
final class MoverTareaRequest extends FormRequest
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
            'estado' => ['required', Rule::enum(EstadoTarea::class)],
            'avance' => ['nullable', 'integer', 'between:0,100'],
        ];
    }

    public function estado(): EstadoTarea
    {
        return $this->enum('estado', EstadoTarea::class) ?? EstadoTarea::PorHacer;
    }

    public function avance(): ?int
    {
        return $this->filled('avance') ? $this->integer('avance') : null;
    }
}
