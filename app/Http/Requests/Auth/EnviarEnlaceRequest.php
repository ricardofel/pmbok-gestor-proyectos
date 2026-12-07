<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\NormalizaElCorreo;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pedir el enlace para recuperar la contraseña (spec 002, FR-007).
 */
final class EnviarEnlaceRequest extends FormRequest
{
    use NormalizaElCorreo;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'correo' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
