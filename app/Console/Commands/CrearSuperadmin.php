<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Usuario;
use App\Services\GestionDeUsuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Crea un Superadmin desde la consola: sin él nadie puede entrar en un sistema vacío
 * (spec 002, research R9). El alta queda en la bitácora con autor «Sistema».
 */
final class CrearSuperadmin extends Command
{
    protected $signature = 'usuarios:crear-superadmin
        {--nombre= : Nombre del Superadmin}
        {--correo= : Correo con el que entrará}';

    protected $description = 'Crea un usuario Superadmin (por ejemplo, el primero de un sistema vacío)';

    public function handle(GestionDeUsuarios $gestionDeUsuarios): int
    {
        $datos = [
            'nombre' => trim($this->opcionOPregunta('nombre', 'Nombre')),
            'correo' => Usuario::normalizarCorreo($this->opcionOPregunta('correo', 'Correo')),
            'password' => (string) $this->secret('Contraseña (mínimo 8 caracteres)'),
            'password_confirmation' => (string) $this->secret('Repite la contraseña'),
        ];

        $validador = Validator::make($datos, [
            'nombre' => ['required', 'string', 'max:120'],
            'correo' => ['required', 'string', 'email', 'max:254', Rule::unique('usuarios', 'correo')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $usuario = $gestionDeUsuarios->crearSuperadmin($datos['nombre'], $datos['correo'], $datos['password']);
        $this->info("Superadmin creado: {$usuario->correo}");

        return self::SUCCESS;
    }

    private function opcionOPregunta(string $opcion, string $pregunta): string
    {
        $valor = $this->option($opcion);

        return is_string($valor) && $valor !== '' ? $valor : (string) $this->ask($pregunta);
    }
}
