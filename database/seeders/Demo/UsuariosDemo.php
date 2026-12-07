<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\AccionAuditoria;
use App\Enums\Rol;
use App\Models\Usuario;
use App\Services\Auditoria;
use Illuminate\Support\Facades\Hash;

/**
 * Usuarios de la demo (spec 013, data-model.md): 1 Superadmin, 3 gerentes, 5 Aprobadores
 * y 10 Miembros, todos con correo de example.com (research 6) y la misma contraseña.
 *
 * @phpstan-type UsuariosDeLaDemo array{superadmin: Usuario, gerentes: list<Usuario>, aprobadores: list<Usuario>, miembros: list<Usuario>}
 */
final class UsuariosDemo
{
    private const GERENTES = ['Andrés Molina', 'Valeria Ríos', 'Diego Paredes'];

    private const APROBADORES = ['Patricia León', 'Jorge Salinas', 'Mónica Vega', 'Raúl Castro', 'Elena Cordero'];

    private const MIEMBROS = [
        'Lucía Benítez', 'Mateo Ortiz', 'Camila Herrera', 'Sebastián Luna', 'Daniela Paz',
        'Nicolás Rojas', 'Gabriela Ponce', 'Tomás Aguirre', 'Isabel Mora', 'Martín Cevallos',
    ];

    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * @return UsuariosDeLaDemo
     */
    public function sembrar(string $contrasena): array
    {
        $hash = Hash::make($contrasena);

        return [
            'superadmin' => $this->crear('Sofía Torres (PMO)', 'superadmin@example.com', Rol::Superadmin, $hash),
            'gerentes' => $this->serie(self::GERENTES, 'gerente', Rol::Administrador, $hash),
            'aprobadores' => $this->serie(self::APROBADORES, 'aprobador', null, $hash),
            'miembros' => $this->serie(self::MIEMBROS, 'miembro', null, $hash),
        ];
    }

    /**
     * @param  list<string>  $nombres
     * @return list<Usuario>
     */
    private function serie(array $nombres, string $prefijo, ?Rol $rol, string $hash): array
    {
        return array_map(
            fn (string $nombre, int $indice): Usuario => $this->crear($nombre, $prefijo.($indice + 1).'@example.com', $rol, $hash),
            $nombres,
            array_keys($nombres),
        );
    }

    private function crear(string $nombre, string $correo, ?Rol $rol, string $hash): Usuario
    {
        $usuario = Usuario::create([
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $hash,
            'rol' => $rol,
            'activo' => true,
        ]);

        $this->auditoria->registrar(AccionAuditoria::Alta, 'usuario', $usuario->id, null, [
            'nombre' => $nombre,
            'correo' => $correo,
            'rol' => $rol?->value,
        ]);

        return $usuario;
    }
}
