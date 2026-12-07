<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Propuesta de avance de fase del gerente (spec 003, FR-009); el comentario es opcional.
 */
final class ProponerAvanceRequest extends FormRequest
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
        return ['comentario' => ['nullable', 'string', 'max:1000']];
    }

    public function comentario(): ?string
    {
        return $this->filled('comentario') ? $this->string('comentario')->value() : null;
    }
}
