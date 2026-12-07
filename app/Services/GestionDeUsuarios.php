<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Altas y cambios de usuarios con su registro en la bitácora (spec 002, historia 3;
 * research R5). La contraseña nunca entra en los valores registrados (FR-024).
 */
final class GestionDeUsuarios
{
    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly RecuperacionDeContrasena $recuperacion,
    ) {}

    /**
     * El primer Superadmin de un sistema vacío, desde la consola: autor «Sistema» (research R9).
     */
    public function crearSuperadmin(string $nombre, string $correo, string $password): Usuario
    {
        $usuario = Usuario::create([
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $password,
            'rol' => Rol::Superadmin,
            'activo' => true,
        ]);

        $this->registrar(AccionAuditoria::Alta, $usuario, null, $this->valoresDeAlta($usuario));

        return $usuario;
    }

    /**
     * Alta sin contraseña: la persona la elige con el enlace que recibe (FR-013).
     */
    public function darDeAlta(Usuario $autor, string $nombre, string $correo, ?Rol $rol): Usuario
    {
        $usuario = Usuario::create(['nombre' => $nombre, 'correo' => $correo, 'rol' => $rol, 'activo' => true]);

        $this->registrar(AccionAuditoria::Alta, $usuario, null, $this->valoresDeAlta($usuario), $autor);
        $this->recuperacion->enviarEnlaceDeAlta($usuario);

        return $usuario;
    }

    /**
     * Registra por separado la edición (nombre y correo que cambian) y el cambio de rol.
     *
     * @throws AuthorizationException si alguien intenta cambiarse su propio rol (FR-016)
     */
    public function actualizar(Usuario $autor, Usuario $usuario, string $nombre, string $correo, ?Rol $rol): void
    {
        if ($rol !== $usuario->rol && $autor->is($usuario)) {
            throw new AuthorizationException('No puedes cambiar tu propio rol.');
        }

        $datosAnteriores = ['nombre' => $usuario->nombre, 'correo' => $usuario->correo];
        $rolAnterior = $usuario->rol;

        $usuario->fill(['nombre' => $nombre, 'correo' => $correo, 'rol' => $rol])->save();

        $datosNuevos = array_diff_assoc(['nombre' => $usuario->nombre, 'correo' => $usuario->correo], $datosAnteriores);
        if ($datosNuevos !== []) {
            $this->registrar(AccionAuditoria::Edicion, $usuario, array_intersect_key($datosAnteriores, $datosNuevos), $datosNuevos, $autor);
        }

        if ($rolAnterior !== $usuario->rol) {
            $this->registrar(AccionAuditoria::CambioRol, $usuario, ['rol' => $rolAnterior?->value], ['rol' => $usuario->rol?->value], $autor);
        }
    }

    /**
     * Baja sin borrar, para conservar su historial (FR-014).
     *
     * @throws AuthorizationException si alguien intenta darse de baja a sí mismo (FR-016)
     */
    public function desactivar(Usuario $autor, Usuario $usuario): void
    {
        if ($autor->is($usuario)) {
            throw new AuthorizationException('No puedes darte de baja a ti mismo.');
        }

        $this->cambiarEstado($autor, $usuario, false, AccionAuditoria::Baja);
    }

    public function reactivar(Usuario $autor, Usuario $usuario): void
    {
        $this->cambiarEstado($autor, $usuario, true, AccionAuditoria::Reactivacion);
    }

    private function cambiarEstado(Usuario $autor, Usuario $usuario, bool $activo, AccionAuditoria $accion): void
    {
        if ($usuario->activo === $activo) {
            return;
        }

        $usuario->update(['activo' => $activo]);
        $this->registrar($accion, $usuario, ['activo' => ! $activo], ['activo' => $activo], $autor);
    }

    /**
     * @param  array<string, mixed>|null  $valorAnterior
     * @param  array<string, mixed>|null  $valorNuevo
     */
    private function registrar(AccionAuditoria $accion, Usuario $usuario, ?array $valorAnterior, ?array $valorNuevo, ?Usuario $autor = null): void
    {
        $this->auditoria->registrar($accion, 'usuario', $usuario->id, $valorAnterior, $valorNuevo, $autor);
    }

    /**
     * @return array{nombre: string, correo: string, rol: string|null, activo: bool}
     */
    private function valoresDeAlta(Usuario $usuario): array
    {
        return [
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol?->value,
            'activo' => $usuario->activo,
        ];
    }
}
