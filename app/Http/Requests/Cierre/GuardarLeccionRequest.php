<?php

declare(strict_types=1);

namespace App\Http\Requests\Cierre;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Registro de una lección aprendida (spec 009, R-009).
 */
final class GuardarLeccionRequest extends FormRequest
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
        return ['descripcion' => ['required', 'string', 'max:1000']];
    }
}
