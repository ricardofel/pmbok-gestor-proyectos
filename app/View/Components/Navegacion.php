<?php

namespace App\View\Components;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

/**
 * Navegación principal (spec 017, FR-002).
 *
 * Cada opción se muestra si su ruta existe y si el usuario pasa la misma Gate o Policy que
 * protege esa ruta (routes/web.php): el menú nunca ofrece algo que daría 403.
 */
class Navegacion extends Component
{
    /**
     * Opciones del menú, en orden. «permiso» es [habilidad, clase o null], o null si es para todos.
     * Para añadir una pantalla, añade su fila con la misma habilidad que protege su ruta.
     *
     * @var list<array{texto: string, ruta: string, seccion: string, permiso: array{0: string, 1: class-string|null}|null}>
     */
    public const OPCIONES = [
        ['texto' => 'Inicio', 'ruta' => 'inicio', 'seccion' => 'inicio', 'permiso' => null],
        ['texto' => 'Proyectos', 'ruta' => 'proyectos.index', 'seccion' => 'proyectos.*', 'permiso' => null],
        ['texto' => 'Cuadro de mando', 'ruta' => 'cmi.portafolio', 'seccion' => 'cmi.*', 'permiso' => ['ver-cmi-portafolio', null]],
        ['texto' => 'Fases', 'ruta' => 'configuracion.fases', 'seccion' => 'configuracion.*', 'permiso' => ['configurar-fases', null]],
        ['texto' => 'Usuarios', 'ruta' => 'usuarios.index', 'seccion' => 'usuarios.*', 'permiso' => ['viewAny', Usuario::class]],
        ['texto' => 'Bitácora', 'ruta' => 'auditoria.index', 'seccion' => 'auditoria.*', 'permiso' => ['viewAny', RegistroAuditoria::class]],
    ];

    /** @var list<array{texto: string, url: string, actual: bool}> */
    public array $opciones;

    public function __construct(public ?Authenticatable $usuario = null)
    {
        $this->opciones = $usuario === null ? [] : $this->opcionesVisibles($usuario);
    }

    /**
     * @return list<array{texto: string, url: string, actual: bool}>
     */
    private function opcionesVisibles(Authenticatable $usuario): array
    {
        $visibles = [];

        foreach (self::OPCIONES as $opcion) {
            if (! Route::has($opcion['ruta']) || ! $this->puede($usuario, $opcion['permiso'])) {
                continue;
            }

            $visibles[] = [
                'texto' => $opcion['texto'],
                'url' => route($opcion['ruta']),
                'actual' => request()->routeIs($opcion['seccion']),
            ];
        }

        return $visibles;
    }

    /**
     * @param  array{0: string, 1: class-string|null}|null  $permiso
     */
    private function puede(Authenticatable $usuario, ?array $permiso): bool
    {
        if ($permiso === null) {
            return true;
        }

        [$habilidad, $argumento] = $permiso;

        return Gate::forUser($usuario)->allows($habilidad, $argumento === null ? [] : [$argumento]);
    }

    public function render(): View
    {
        return view('components.navegacion');
    }
}
