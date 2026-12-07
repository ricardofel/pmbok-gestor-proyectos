<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Rol;
use App\Notifications\EnlaceDeContrasena;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use MongoDB\Laravel\Auth\User as Authenticatable;

/**
 * Persona con acceso (colección `usuarios`, spec 002 data-model.md).
 *
 * @property string $id
 * @property string $nombre
 * @property string $correo
 * @property string|null $password resumen de la contraseña (nulo hasta que la elige), nunca en claro
 * @property Rol|null $rol
 * @property bool $activo
 */
#[Fillable(['nombre', 'correo', 'password', 'rol', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable;

    protected $table = 'usuarios';

    /** @var array<string, mixed> */
    protected $attributes = [
        'rol' => null,
        'activo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rol' => Rol::class,
            'activo' => 'boolean',
        ];
    }

    /**
     * El correo se guarda en minúsculas y sin espacios, para que sea único sin
     * distinguir mayúsculas (FR-015).
     *
     * @return Attribute<string, string>
     */
    protected function correo(): Attribute
    {
        return Attribute::make(set: fn (string $correo): string => self::normalizarCorreo($correo));
    }

    public static function normalizarCorreo(string $correo): string
    {
        return Str::lower(trim($correo));
    }

    public function esSuperadmin(): bool
    {
        return $this->rol === Rol::Superadmin;
    }

    public function esGerente(): bool
    {
        return $this->rol === Rol::Administrador;
    }

    /**
     * @return HasMany<Membresia, $this>
     */
    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class, 'usuario_id');
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function routeNotificationForMail(Notification $notificacion): string
    {
        return $this->correo;
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new EnlaceDeContrasena($token));
    }
}
