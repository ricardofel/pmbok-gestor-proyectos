<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    public const CONTRASENA = 'contrasena-de-prueba';

    protected static ?string $resumenDeContrasena = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'correo' => fake()->unique()->safeEmail(),
            'password' => static::$resumenDeContrasena ??= Hash::make(self::CONTRASENA),
            'rol' => null,
            'activo' => true,
        ];
    }

    public function superadmin(): static
    {
        return $this->state(['rol' => Rol::Superadmin]);
    }

    public function gerente(): static
    {
        return $this->state(['rol' => Rol::Administrador]);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
