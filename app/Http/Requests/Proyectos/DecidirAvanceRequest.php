<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Aprobación o rechazo del avance por un Aprobador, con comentario obligatorio (FR-010).
 */
final class DecidirAvanceRequest extends FormRequest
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
        return ['comentario' => ['required', 'string', 'max:1000']];
    }
}
