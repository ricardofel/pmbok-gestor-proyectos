<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Usuario;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo con el enlace para elegir o restablecer la contraseña (spec 002, CU-02).
 * Lo usan el alta de usuarios y «¿Olvidaste tu contraseña?».
 */
final class EnlaceDeContrasena extends Notification
{
    public function __construct(public readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(Usuario $usuario): array
    {
        return ['mail'];
    }

    public function toMail(Usuario $usuario): MailMessage
    {
        $minutos = (int) config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Elige tu contraseña · '.config('app.name'))
            ->greeting('Hola, '.$usuario->nombre)
            ->line('Recibes este correo porque se ha pedido elegir o restablecer la contraseña de tu cuenta.')
            ->action('Elegir contraseña', $this->enlace($usuario))
            ->line("El enlace caduca en {$minutos} minutos y sirve una sola vez.")
            ->line('Si no lo has pedido tú, no hagas nada: tu contraseña no cambia.');
    }

    /**
     * El enlace sale siempre de APP_URL y nunca de la cabecera Host de la petición:
     * si no, quien pide el enlace podría hacer que apunte a su propio dominio y
     * quedarse con el token (envenenamiento de la cabecera Host).
     */
    private function enlace(Usuario $usuario): string
    {
        $ruta = route('contrasena.restablecer', ['token' => $this->token, 'correo' => $usuario->correo], false);

        return rtrim((string) config('app.url'), '/').$ruta;
    }
}
