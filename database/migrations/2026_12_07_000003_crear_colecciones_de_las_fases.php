<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

// Spec 020 (data-model.md): colecciones de Inicio a Cierre con los índices de ADR-002.
// Lo embebido en `proyectos` (acta, interesados, plan e informe final) no necesita colección.
return new class extends Migration
{
    /**
     * Colección => índices; cada índice es la lista de sus campos y si es único.
     *
     * @var array<string, list<array{0: list<string>, 1: bool}>>
     */
    private const INDICES = [
        'lineas_base' => [[['proyecto_id', 'tipo', 'version'], true]],
        'tareas' => [[['proyecto_id', 'estado'], false], [['responsable_id'], false]],
        'registros_horas' => [[['proyecto_id', 'fecha'], false], [['tarea_id'], false]],
        'incidentes' => [[['proyecto_id', 'estado'], false]],
        'entregables' => [[['proyecto_id', 'estado'], false]],
        'solicitudes_cambio' => [[['proyecto_id', 'estado'], false]],
        'riesgos' => [[['proyecto_id', 'estado'], false]],
        'lecciones' => [[['proyecto_id'], false]],
        'cortes_evm' => [[['proyecto_id', 'fecha_corte'], false]],
    ];

    public function up(): void
    {
        foreach (self::INDICES as $coleccion => $indices) {
            Schema::create($coleccion, function (Blueprint $tabla) use ($indices): void {
                foreach ($indices as [$campos, $unico]) {
                    $unico ? $tabla->unique($campos) : $tabla->index($campos);
                }
            });
        }

        // Los proyectos anteriores no tienen interesados: lista vacía, como los nuevos.
        DB::connection('mongodb')->table('proyectos')->whereNull('interesados')->update(['interesados' => []]);
    }

    public function down(): void
    {
        foreach (array_keys(self::INDICES) as $coleccion) {
            Schema::dropIfExists($coleccion);
        }
    }
};
