<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Resolución de un incidente (spec 007, FR-012).
 */
final class ResolverIncidenteRequest extends FormRequest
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
        return ['resolucion' => ['required', 'string', 'max:2000']];
    }

    public function resolucion(): string
    {
        return $this->string('resolucion')->trim()->value();
    }
}
