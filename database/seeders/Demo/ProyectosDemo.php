<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\EstadoEntregable;
use App\Enums\EstadoTarea;
use App\Enums\RolProyecto;
use App\Models\CorteValorGanado;
use App\Models\Entregable;
use App\Models\Incidente;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\EquipoDelProyecto;
use App\Services\Fases;
use App\Services\Portafolio;
use Carbon\CarbonImmutable;

/**
 * Proyectos de la demo (spec 013, data-model.md y research 2): cada uno se registra en
 * Inicio y avanza con los mismos Services que la aplicación, en nombre de su gerente y
 * de su Aprobador, así que el historial y la bitácora son reales. El reloj se mueve
 * hacia atrás para que la historia tenga fechas creíbles y el CMI dé verde, amarillo y
 * rojo con los umbrales por defecto de la spec 005 (research 3 y 4).
 *
 * Cuando lleguen las specs 004 a 009, cada fase debe crear aquí su artefacto (acta, EDT,
 * tareas, valor ganado…) en lugar de marcar el entregable a mano.
 *
 * @phpstan-import-type UsuariosDeLaDemo from UsuariosDemo
 */
final class ProyectosDemo
{
    /**
     * Días atrás en que se registró cada proyecto y en que se aprobó cada paso de fase,
     * cuántos entregables de la fase actual están completos y su gerente (0 a 2).
     *
     * @var list<array{nombre: string, gerente: int, registro: int, aprobaciones: list<int>, completos: int}>
     */
    private const PROYECTOS = [
        // Inicio, 5 días: verde. El acta sigue en borrador (paso 3 y plan B).
        ['nombre' => 'Portal de trámites en línea', 'gerente' => 0, 'registro' => 5, 'aprobaciones' => [], 'completos' => 0],
        // Planificación, 12 días: verde (paso 4).
        ['nombre' => 'App móvil de citas médicas', 'gerente' => 0, 'registro' => 20, 'aprobaciones' => [12], 'completos' => 1],
        // Ejecución, 35 días: amarillo (paso 5).
        ['nombre' => 'Sistema de inventario de bodega', 'gerente' => 1, 'registro' => 80, 'aprobaciones' => [70, 35], 'completos' => 1],
        // Seguimiento y control, 65 días: rojo (paso 6).
        ['nombre' => 'Migración del ERP financiero', 'gerente' => 1, 'registro' => 150, 'aprobaciones' => [140, 110, 65], 'completos' => 0],
        // Cierre, 20 días, con todo listo para cerrar: verde (paso 7).
        ['nombre' => 'Intranet de recursos humanos', 'gerente' => 2, 'registro' => 120, 'aprobaciones' => [110, 85, 50, 20], 'completos' => PHP_INT_MAX],
    ];

    private CarbonImmutable $hoy;

    public function __construct(
        private readonly Portafolio $portafolio,
        private readonly EquipoDelProyecto $equipo,
        private readonly Fases $fases,
    ) {
        $this->hoy = CarbonImmutable::now();
    }

    /**
     * @param  UsuariosDeLaDemo  $usuarios
     */
    public function sembrar(array $usuarios): void
    {
        $this->hoy = CarbonImmutable::now();

        foreach (self::PROYECTOS as $indice => $datos) {
            $gerente = $usuarios['gerentes'][$datos['gerente']];
            $aprobador = $usuarios['aprobadores'][$indice];

            $this->viajarA($datos['registro']);
            $proyecto = $this->portafolio->registrar($usuarios['superadmin'], $datos['nombre'], $gerente);
            $this->equipo->agregar($gerente, $proyecto, $aprobador, RolProyecto::Aprobador);
            $this->equipo->agregar($gerente, $proyecto, $usuarios['miembros'][2 * $indice], RolProyecto::Miembro);
            $this->equipo->agregar($gerente, $proyecto, $usuarios['miembros'][2 * $indice + 1], RolProyecto::Miembro);

            foreach ($datos['aprobaciones'] as $diasAtras) {
                $this->avanzar($proyecto, $gerente, $aprobador, $diasAtras);
            }

            $this->viajarA(1);
            $this->completar($proyecto, $gerente, $datos['completos']);
            $this->artefactos($proyecto, $indice, $gerente);
        }
    }

    /**
     * Artefactos de las fases de trabajo (specs 004, 007 y 009) para que las pantallas y el
     * CMI de la demo tengan datos: líneas base, tareas, horas, entregables, incidentes,
     * riesgos, valor ganado y lecciones aprendidas, según la fase de cada proyecto.
     */
    private function artefactos(Proyecto $proyecto, int $indice, Usuario $gerente): void
    {
        if ($indice < 2) {
            return;
        }

        LineaBase::factory()->for($proyecto)->alcance()->aprobada()->create();
        LineaBase::factory()->for($proyecto)->cronograma()->aprobada()->create();
        LineaBase::factory()->for($proyecto)->costo([12000.0, 8000.0])->aprobada()->create();

        $hecha = Tarea::factory()->for($proyecto)->estado(EstadoTarea::Hecha, 100)->create(['titulo' => 'Análisis de requisitos', 'responsable_id' => $gerente->id]);
        Tarea::factory()->for($proyecto)->estado(EstadoTarea::EnCurso, 60)->create(['titulo' => 'Desarrollo del módulo principal', 'responsable_id' => $gerente->id]);
        Tarea::factory()->for($proyecto)->create(['titulo' => 'Pruebas de aceptación']);
        RegistroHoras::factory()->for($proyecto)->create(['tarea_id' => $hecha->id, 'usuario_id' => $gerente->id, 'horas' => 40.0, 'costo' => 1200.0]);

        $cierre = $indice === 4;
        $conformidad = [[
            'fecha' => CarbonImmutable::now('UTC')->toIso8601String(),
            'usuario_id' => $gerente->id,
            'aceptado' => true,
            'comentario' => 'El cliente firmó el acta de aceptación.',
            'motivo' => null,
            'adjunto' => null,
        ]];
        Entregable::factory()->for($proyecto)->create($cierre
            ? ['nombre' => 'Documento de requisitos', 'estado' => EstadoEntregable::Aceptado, 'evidencias' => $conformidad]
            : ['nombre' => 'Documento de requisitos', 'estado' => EstadoEntregable::Presentado]);
        Entregable::factory()->for($proyecto)->create($cierre
            ? ['nombre' => 'Primera versión del sistema', 'estado' => EstadoEntregable::Aceptado, 'evidencias' => $conformidad]
            : ['nombre' => 'Primera versión del sistema']);

        Riesgo::factory()->for($proyecto)->conSeveridad(4, 5)->create(['descripcion' => 'Retraso del proveedor de infraestructura', 'responsable' => $gerente->nombre]);
        Incidente::factory()->for($proyecto)->create(['descripcion' => 'El cliente no puede acceder al entorno de pruebas', 'responsable' => $gerente->nombre]);

        if ($indice >= 3) {
            // Seguimiento: CPI 0,87 y SPI 0,83 (rojo); Cierre: CPI 1,02 y SPI 1,00 (verde).
            CorteValorGanado::factory()->for($proyecto)->create($cierre
                ? ['bac' => 20000.0, 'pv' => 20000.0, 'ev' => 20000.0, 'ac' => 19600.0]
                : ['bac' => 20000.0, 'pv' => 12000.0, 'ev' => 10000.0, 'ac' => 11500.0]);
        }

        if ($cierre) {
            LeccionAprendida::factory()->for($proyecto)->create(['usuario_id' => $gerente->id, 'descripcion' => 'Validar con el cliente cada entrega parcial evita retrabajo al final.']);
        }
    }

    private function avanzar(Proyecto $proyecto, Usuario $gerente, Usuario $aprobador, int $diasAtras): void
    {
        $fase = $proyecto->fase_actual->etiqueta();

        $this->viajarA($diasAtras + 1);
        $this->completar($proyecto, $gerente, PHP_INT_MAX);
        $this->fases->proponerAvance($gerente, $proyecto, "Entregables de {$fase} completos.");

        $this->viajarA($diasAtras);
        $this->fases->aprobarAvance($aprobador, $proyecto, "Conforme con los entregables de {$fase}.");
    }

    /**
     * Marca como completos los primeros $cuantos entregables pendientes de la fase actual.
     */
    private function completar(Proyecto $proyecto, Usuario $gerente, int $cuantos): void
    {
        foreach (array_slice($proyecto->entregablesPendientes(), 0, $cuantos) as $entregable) {
            $this->fases->marcarEntregable($gerente, $proyecto, $entregable['clave'], true);
        }
    }

    private function viajarA(int $diasAtras): void
    {
        CarbonImmutable::setTestNow($this->hoy->subDays($diasAtras));
    }
}
