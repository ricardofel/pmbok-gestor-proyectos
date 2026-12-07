<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use MongoDB\Laravel\Schema\Blueprint;

// Spec 003 (data-model.md): índices del portafolio y plantillas de entregables
// obligatorios por fase, con la lista por defecto (FR-020).
return new class extends Migration
{
    /**
     * @var array<string, list<array{0: string, 1: list<string>}>>
     */
    private const ENTREGABLES_POR_DEFECTO = [
        'inicio' => [
            ['Acta de constitución', ['enfoque_y_ciclo_de_vida']],
            ['Registro de interesados', ['interesados']],
        ],
        'planificacion' => [
            ['Plan del proyecto', ['planificacion']],
            ['Registro de riesgos', ['incertidumbre']],
            ['Matriz RACI', ['equipo']],
            ['Líneas base aprobadas', ['planificacion', 'medicion']],
        ],
        'ejecucion' => [
            ['Entregables presentados al cliente', ['entrega']],
            ['Registro de horas y costos', ['trabajo_del_proyecto']],
        ],
        'seguimiento_y_control' => [
            ['Corte de valor ganado', ['medicion']],
            ['Solicitudes de cambio resueltas', ['trabajo_del_proyecto']],
        ],
        'cierre' => [
            ['Conformidad del cliente', ['entrega']],
            ['Lecciones aprendidas', ['equipo']],
            ['Informe final', ['medicion']],
        ],
    ];

    public function up(): void
    {
        // Portafolio filtrado por fase y estado (R-003); gerente_id ya lo creó la spec 002.
        Schema::table('proyectos', function (Blueprint $coleccion): void {
            $coleccion->index('fase_actual');
            $coleccion->index('estado');
        });

        Schema::create('plantillas_fase', function (Blueprint $coleccion): void {
            $coleccion->unique('fase');
        });

        foreach (self::ENTREGABLES_POR_DEFECTO as $fase => $entregables) {
            DB::connection('mongodb')->table('plantillas_fase')->insert([
                'fase' => $fase,
                'entregables' => $this->plantilla($entregables),
            ]);
        }

        $this->completarProyectosAnteriores();
    }

    /**
     * Los proyectos creados con la spec 002 no tienen fases: empiezan en Inicio, en curso.
     */
    private function completarProyectosAnteriores(): void
    {
        $fases = array_map(fn (string $fase): array => [
            'fase' => $fase,
            'fecha_inicio' => $fase === 'inicio' ? CarbonImmutable::now('UTC')->toIso8601String() : null,
            'completada' => false,
            'entregables' => $fase === 'inicio'
                ? array_map(fn (array $entregable): array => [...$entregable, 'completado' => false], $this->plantilla(self::ENTREGABLES_POR_DEFECTO['inicio']))
                : [],
            'propuesta' => null,
            'aprobaciones' => [],
        ], array_keys(self::ENTREGABLES_POR_DEFECTO));

        DB::connection('mongodb')->table('proyectos')->whereNull('fases')->update([
            'fase_actual' => 'inicio',
            'estado' => 'en_curso',
            'fases' => $fases,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: list<string>}>  $entregables
     * @return list<array{clave: string, nombre: string, dominios: list<string>}>
     */
    private function plantilla(array $entregables): array
    {
        return array_map(fn (array $entregable): array => [
            'clave' => Str::slug($entregable[0]),
            'nombre' => $entregable[0],
            'dominios' => $entregable[1],
        ], $entregables);
    }

    public function down(): void
    {
        Schema::dropIfExists('plantillas_fase');

        Schema::table('proyectos', function (Blueprint $coleccion): void {
            $coleccion->dropIndex(['fase_actual']);
            $coleccion->dropIndex(['estado']);
        });
    }
};
