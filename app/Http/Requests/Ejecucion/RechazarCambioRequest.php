<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rechazo de una solicitud de cambio, con motivo obligatorio (spec 007, FR-009).
 */
final class RechazarCambioRequest extends FormRequest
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
        return ['motivo' => ['required', 'string', 'max:2000']];
    }

    public function motivo(): string
    {
        return $this->string('motivo')->trim()->value();
    }
}
