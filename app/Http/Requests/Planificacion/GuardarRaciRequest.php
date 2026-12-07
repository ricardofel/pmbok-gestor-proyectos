<?php

declare(strict_types=1);

namespace App\Http\Requests\Planificacion;

use App\Enums\ResponsabilidadRaci;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Asignación en la matriz RACI (spec 004, CU-16).
 */
final class GuardarRaciRequest extends FormRequest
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
            'actividad' => ['required', 'string', 'max:120'],
            'persona' => ['required', 'string', 'max:120'],
            'responsabilidad' => ['required', Rule::enum(ResponsabilidadRaci::class)],
        ];
    }

    /**
     * @return array{actividad: string, persona: string, responsabilidad: string}
     */
    public function datos(): array
    {
        return [
            'actividad' => $this->string('actividad')->trim()->value(),
            'persona' => $this->string('persona')->trim()->value(),
            'responsabilidad' => $this->string('responsabilidad')->value(),
        ];
    }
}
