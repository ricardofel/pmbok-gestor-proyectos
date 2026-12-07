<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

// Colecciones e índices de la spec 002 (ADR-002, data-model.md). MongoDB no tiene
// esquema: la migración solo crea las colecciones y sus índices.
return new class extends Migration
{
    private const SEGUNDOS_DE_VIDA_DE_UN_TOKEN = 3600;

    public function up(): void
    {
        // Inicio de sesión por correo, único sin distinguir mayúsculas (el modelo lo guarda en minúsculas).
        Schema::create('usuarios', function (Blueprint $coleccion): void {
            $coleccion->unique('correo');
        });

        // Tokens del password broker de Laravel; MongoDB borra solos los caducados.
        Schema::create('password_reset_tokens', function (Blueprint $coleccion): void {
            $coleccion->index('email');
            $coleccion->expire('created_at', self::SEGUNDOS_DE_VIDA_DE_UN_TOKEN);
        });

        // Portafolio por gerente (R-003); la spec 003 añade fase_actual y estado.
        Schema::create('proyectos', function (Blueprint $coleccion): void {
            $coleccion->index('gerente_id');
        });

        // Autorización por proyecto (RQ-01) y «mis proyectos».
        Schema::create('membresias', function (Blueprint $coleccion): void {
            $coleccion->unique(['proyecto_id', 'usuario_id']);
            $coleccion->index('usuario_id');
        });

        // Bitácora filtrable por fecha, autor y registro afectado (R-002).
        Schema::create('auditoria', function (Blueprint $coleccion): void {
            $coleccion->index('fecha');
            $coleccion->index('usuario_id');
            $coleccion->index(['entidad', 'entidad_id']);
        });
    }

    public function down(): void
    {
        foreach (['auditoria', 'membresias', 'proyectos', 'password_reset_tokens', 'usuarios'] as $coleccion) {
            Schema::dropIfExists($coleccion);
        }
    }
};
