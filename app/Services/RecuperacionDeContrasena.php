<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;

/**
 * Enlaces para elegir o restablecer la contraseña (spec 002, historia 4; research R2).
 * El broker de Laravel guarda el token con un resumen, lo anula al usarse y lo da por
 * caducado a los 60 minutos. Un usuario desactivado no recibe enlace ni puede usarlo.
 */
final class RecuperacionDeContrasena
{
    private const ENVIOS_POR_CORREO = 1;

    private const SEGUNDOS_ENTRE_ENVIOS = 60;

    public function __construct(
        private readonly PasswordBrokerFactory $brokers,
        private readonly RateLimiter $limitador,
        private readonly Dispatcher $eventos,
    ) {}

    /**
     * Envía el enlace si el correo es de un usuario activo. Devuelve false si ya se pidió
     * uno para ese correo en el último minuto, tenga cuenta o no, para no revelar cuáles
     * existen (FR-007).
     */
    public function enviarEnlace(string $correo): bool
    {
        $clave = 'enlace-de-contrasena:'.$correo;

        if ($this->limitador->tooManyAttempts($clave, self::ENVIOS_POR_CORREO)) {
            return false;
        }

        $this->limitador->hit($clave, self::SEGUNDOS_ENTRE_ENVIOS);
        $this->broker()->sendResetLink(['correo' => $correo, 'activo' => true]);

        return true;
    }

    /**
     * Enlace para que una persona recién dada de alta elija su contraseña: sin el límite
     * de un envío por minuto, que es para las peticiones anónimas (FR-013).
     */
    public function enviarEnlaceDeAlta(Usuario $usuario): void
    {
        $this->broker()->sendResetLink(['correo' => $usuario->correo, 'activo' => true]);
    }

    /**
     * Cambia la contraseña si el enlace es válido, no ha caducado y es de ese correo.
     */
    public function restablecer(string $correo, string $token, string $password): bool
    {
        $credenciales = ['correo' => $correo, 'token' => $token, 'password' => $password, 'activo' => true];

        $estado = $this->broker()->reset($credenciales, function (Usuario $usuario, string $password): void {
            $usuario->forceFill(['password' => $password]);
            $usuario->setRememberToken(Str::random(60));
            $usuario->save();

            $this->eventos->dispatch(new PasswordReset($usuario));
        });

        return $estado === PasswordBroker::PASSWORD_RESET;
    }

    private function broker(): PasswordBroker
    {
        return $this->brokers->broker();
    }
}
