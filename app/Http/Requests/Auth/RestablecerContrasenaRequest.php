<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\NormalizaElCorreo;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Elegir la contraseña nueva con el enlace recibido (spec 002, FR-008 y FR-009).
 */
final class RestablecerContrasenaRequest extends FormRequest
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
            'token' => ['required', 'string'],
            'correo' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
