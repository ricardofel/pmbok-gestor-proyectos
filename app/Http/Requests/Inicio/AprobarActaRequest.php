<?php

declare(strict_types=1);

namespace App\Http\Requests\Inicio;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Aprobación del acta de constitución por el Aprobador (spec 004, CU-15).
 */
final class AprobarActaRequest extends FormRequest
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
