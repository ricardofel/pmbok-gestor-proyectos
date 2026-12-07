<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\NormalizaElCorreo;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Inicio de sesión (spec 002, FR-001 a FR-004; research R1): el mismo error para
 * cualquier fallo y una espera tras 5 intentos fallidos con el mismo correo e IP.
 */
final class IniciarSesionRequest extends FormRequest
{
    use NormalizaElCorreo;

    private const INTENTOS_PERMITIDOS = 5;

    private const SEGUNDOS_DE_ESPERA = 60;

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
            'correo' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Un usuario desactivado no cumple `activo => true` y recibe el mismo error genérico.
     *
     * @throws ValidationException
     */
    public function autenticar(): void
    {
        $this->asegurarQueNoEstaBloqueado();

        $credenciales = [
            'correo' => $this->string('correo')->value(),
            'password' => $this->string('password')->value(),
            'activo' => true,
        ];

        if (! Auth::attempt($credenciales)) {
            RateLimiter::hit($this->claveDelLimite(), self::SEGUNDOS_DE_ESPERA);

            throw ValidationException::withMessages(['correo' => __('auth.failed')]);
        }

        RateLimiter::clear($this->claveDelLimite());
    }

    /**
     * @throws ValidationException
     */
    private function asegurarQueNoEstaBloqueado(): void
    {
        if (! RateLimiter::tooManyAttempts($this->claveDelLimite(), self::INTENTOS_PERMITIDOS)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'correo' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->claveDelLimite())]),
        ]);
    }

    private function claveDelLimite(): string
    {
        return 'iniciar-sesion:'.$this->string('correo')->value().'|'.$this->ip();
    }
}
