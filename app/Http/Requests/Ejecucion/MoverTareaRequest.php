<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use App\Enums\EstadoTarea;
use App\Services\Tareas;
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
            'avance' => [
                'nullable', 'integer', 'between:0,100',
                Rule::when($this->input('estado') === EstadoTarea::EnCurso->value, ['max:'.Tareas::AVANCE_MAXIMO_EN_CURSO]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['avance.max' => 'Una tarea en curso va del 0 al 99 %: al terminarla, muévela a «hecha».'];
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
