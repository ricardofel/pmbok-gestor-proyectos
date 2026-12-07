<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Marcar un entregable obligatorio de la fase actual (spec 003, FR-008).
 */
final class MarcarEntregableRequest extends FormRequest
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
        return ['completado' => ['required', 'boolean']];
    }
}
