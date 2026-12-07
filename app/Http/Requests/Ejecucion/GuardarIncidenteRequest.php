<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use App\Enums\PrioridadIncidente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de un incidente (spec 007, FR-012).
 */
final class GuardarIncidenteRequest extends FormRequest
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
            'descripcion' => ['required', 'string', 'max:2000'],
            'prioridad' => ['required', Rule::enum(PrioridadIncidente::class)],
            'responsable' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array{descripcion: string, prioridad: PrioridadIncidente, responsable: string|null}
     */
    public function datos(): array
    {
        return [
            'descripcion' => $this->string('descripcion')->trim()->value(),
            'prioridad' => $this->enum('prioridad', PrioridadIncidente::class) ?? PrioridadIncidente::Media,
            'responsable' => $this->filled('responsable') ? $this->string('responsable')->trim()->value() : null,
        ];
    }
}
