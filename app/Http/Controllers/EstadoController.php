<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ComprobadorDeEstado;
use Illuminate\Http\Response;

/**
 * Página de estado: dice si la aplicación funciona y si llega a la base de datos.
 */
final class EstadoController extends Controller
{
    public function __invoke(ComprobadorDeEstado $comprobador): Response
    {
        $estado = $comprobador->comprobar();

        return response()
            ->view('estado', ['estado' => $estado], $estado->codigoHttp())
            ->header('Cache-Control', 'no-store');
    }
}
