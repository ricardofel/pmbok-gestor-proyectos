<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Metricas;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mide cada petición y la registra en las métricas de Prometheus (spec 011, research R2 y R4).
 *
 * Es el primero de la pila global, así que cubre los demás middlewares, el enrutado, el
 * controlador y la vista. Si el almacén de métricas falla, la petición se atiende igual y el
 * fallo queda en el registro: las métricas nunca tiran la aplicación.
 */
final class RegistrarMetricas
{
    private const NANOSEGUNDOS_POR_SEGUNDO = 1_000_000_000;

    private const RUTA_DE_LAS_METRICAS = 'metricas';

    public function __construct(private readonly Container $contenedor) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $inicio = hrtime(true);

        $respuesta = $next($request);

        $segundos = (hrtime(true) - $inicio) / self::NANOSEGUNDOS_POR_SEGUNDO;
        $this->registrar($request, $respuesta, $segundos);

        return $respuesta;
    }

    private function registrar(Request $request, Response $respuesta, float $segundos): void
    {
        $ruta = $request->route();
        $ruta = $ruta instanceof Route ? $ruta : null;

        if ($ruta?->getName() === self::RUTA_DE_LAS_METRICAS) {
            return;
        }

        try {
            $this->contenedor->make(Metricas::class)->registrarPeticion(
                $request->getMethod(),
                $ruta?->uri(),
                $respuesta->getStatusCode(),
                $segundos,
                // La memoria que usó la petición. Con true daría la reservada al sistema, que
                // va en bloques de 2 MiB y sale igual en todas las rutas (research R2).
                memory_get_peak_usage(),
            );
        } catch (Throwable $error) {
            Log::warning('metricas: no se pudo registrar la petición', ['error' => $error->getMessage()]);
        }
    }
}
