<?php

namespace App\View\Components;

use BackedEnum;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

/**
 * Navegación principal según el rol global del usuario (spec 017, FR-002).
 *
 * Una opción se muestra si el usuario tiene uno de sus roles (o la opción no pide rol) y si su
 * ruta ya existe: las opciones aparecen solas cuando se fusiona la spec que crea la pantalla.
 */
class Navegacion extends Component
{
    public const ROL_SUPERADMIN = 'SUPERADMIN';

    /**
     * Opciones del menú, en orden. Para añadir una pantalla, añade su fila.
     *
     * @var list<array{texto: string, ruta: string, roles: list<string>}>
     */
    public const OPCIONES = [
        ['texto' => 'Portafolio', 'ruta' => 'proyectos.index', 'roles' => []],
        ['texto' => 'Usuarios', 'ruta' => 'usuarios.index', 'roles' => [self::ROL_SUPERADMIN]],
        ['texto' => 'Bitácora', 'ruta' => 'auditoria.index', 'roles' => [self::ROL_SUPERADMIN]],
    ];

    /** @var list<array{texto: string, url: string, actual: bool}> */
    public array $opciones;

    public function __construct(public ?Authenticatable $usuario = null)
    {
        $this->opciones = $this->opcionesVisibles(self::rolDe($usuario));
    }

    /**
     * Rol global del usuario como texto en mayúsculas (texto o enum respaldado; lo fija la 002).
     */
    public static function rolDe(?Authenticatable $usuario): ?string
    {
        $rol = $usuario instanceof Model ? $usuario->getAttribute('rol') : null;

        if ($rol instanceof BackedEnum) {
            $rol = $rol->value;
        }

        return is_string($rol) && $rol !== '' ? strtoupper($rol) : null;
    }

    /**
     * @return list<array{texto: string, url: string, actual: bool}>
     */
    private function opcionesVisibles(?string $rol): array
    {
        $visibles = [];

        foreach (self::OPCIONES as $opcion) {
            $permitida = $opcion['roles'] === [] || in_array($rol, $opcion['roles'], true);

            if (! $permitida || ! Route::has($opcion['ruta'])) {
                continue;
            }

            $seccion = strstr($opcion['ruta'], '.', true) ?: $opcion['ruta'];

            $visibles[] = [
                'texto' => $opcion['texto'],
                'url' => route($opcion['ruta']),
                'actual' => request()->routeIs($seccion, $seccion.'.*'),
            ];
        }

        return $visibles;
    }

    public function render(): View
    {
        return view('components.navegacion');
    }
}
