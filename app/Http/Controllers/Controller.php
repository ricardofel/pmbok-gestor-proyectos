<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /**
     * Un registro de otro proyecto en la dirección da 404 (spec 007, contrato rutas-y-permisos).
     */
    protected function asegurarQueEsDe(Proyecto $proyecto, Model $registro): void
    {
        abort_unless($registro->getAttribute('proyecto_id') === $proyecto->id, 404);
    }
}
