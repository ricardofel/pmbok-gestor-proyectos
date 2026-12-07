<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Conformidad del cliente con un entregable presentado: el rechazo exige motivo (spec 007, FR-011).
 */
final class ConformidadRequest extends FormRequest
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
            'aceptado' => ['required', 'boolean'],
            'comentario' => ['nullable', 'string', 'max:2000'],
            'motivo' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn (): bool => ! $this->boolean('aceptado'))],
        ];
    }

    public function aceptado(): bool
    {
        return $this->boolean('aceptado');
    }

    public function comentario(): ?string
    {
        return $this->filled('comentario') ? $this->string('comentario')->trim()->value() : null;
    }

    public function motivo(): ?string
    {
        return $this->filled('motivo') ? $this->string('motivo')->trim()->value() : null;
    }
}
