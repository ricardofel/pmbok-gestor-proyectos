<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Metricas;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Prometheus\RenderTextFormat;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/**
 * GET /metrics: las métricas de la aplicación para Prometheus (spec 011, contracts/metricas-http.md).
 *
 * Solo responde a las redes de config('metricas.redes_permitidas'); para el resto, la ruta no
 * existe (404). La dirección es la de la conexión (REMOTE_ADDR), nunca una cabecera que el
 * cliente pueda inventar.
 */
final class MetricasController extends Controller
{
    public function __invoke(Request $request, Metricas $metricas): Response
    {
        abort_unless($this->desdeRedPermitida($request), 404);

        try {
            $texto = $metricas->exponer();
        } catch (Throwable $error) {
            Log::warning('metricas: no se pudieron leer las métricas', ['error' => $error->getMessage()]);

            return response('Métricas no disponibles.', 503, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
        }

        return response($texto, 200, ['Content-Type' => RenderTextFormat::MIME_TYPE, 'Cache-Control' => 'no-store']);
    }

    private function desdeRedPermitida(Request $request): bool
    {
        $ip = $request->server->get('REMOTE_ADDR');
        $redes = config('metricas.redes_permitidas');

        return is_string($ip) && is_array($redes) && IpUtils::checkIp($ip, array_values(array_filter($redes, is_string(...))));
    }
}
