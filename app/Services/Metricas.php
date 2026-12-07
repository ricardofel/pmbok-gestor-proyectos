<?php

declare(strict_types=1);

namespace App\Services;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\APCng;
use Prometheus\Storage\InMemory;

/**
 * Métricas de Prometheus de la aplicación (spec 011, componente exportador-metricas, ADR-009).
 *
 * Dos histogramas por petición: la duración (método, patrón de ruta y código) y la memoria
 * máxima reservada (patrón de ruta). Las etiquetas solo toman valores de conjuntos cerrados
 * (research R13): nunca un identificador ni una dirección concreta.
 */
final class Metricas
{
    public const RUTA_DESCONOCIDA = 'sin-ruta';

    public const METODO_DESCONOCIDO = 'OTRO';

    private const METODOS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    /**
     * @param  list<float>  $cubosDuracion  segundos
     * @param  list<float>  $cubosMemoria  bytes
     */
    public function __construct(
        private readonly CollectorRegistry $registro,
        private readonly string $espacio,
        private readonly array $cubosDuracion,
        private readonly array $cubosMemoria,
    ) {}

    /**
     * Registra una petición atendida.
     *
     * @param  string|null  $patronRuta  el URI de la ruta de Laravel (proyectos/{proyecto}), o null si no hubo ruta
     */
    public function registrarPeticion(string $metodo, ?string $patronRuta, int $codigo, float $segundos, int $memoriaBytes): void
    {
        $ruta = self::ruta($patronRuta);

        $this->registro
            ->getOrRegisterHistogram(
                $this->espacio,
                'http_duracion_segundos',
                'Duración de las peticiones HTTP atendidas por la aplicación',
                ['metodo', 'ruta', 'codigo'],
                $this->cubosDuracion,
            )
            ->observe($segundos, [self::metodo($metodo), $ruta, (string) $codigo]);

        $this->registro
            ->getOrRegisterHistogram(
                $this->espacio,
                'http_memoria_pico_bytes',
                'Memoria máxima reservada por el proceso durante cada petición',
                ['ruta'],
                $this->cubosMemoria,
            )
            ->observe((float) $memoriaBytes, [$ruta]);
    }

    /**
     * El almacén de los contadores: APCu, compartido entre los procesos de PHP-FPM (S-12), si
     * se pide y está activo; si no (las pruebas, la consola), la memoria de la petición.
     */
    public static function almacen(string $tipo): Adapter
    {
        return $tipo === 'apcu' && self::apcuDisponible() ? new APCng : new InMemory;
    }

    public static function apcuDisponible(): bool
    {
        return function_exists('apcu_enabled') && apcu_enabled();
    }

    /**
     * Las métricas en el formato de texto de Prometheus.
     */
    public function exponer(): string
    {
        return (new RenderTextFormat)->render($this->registro->getMetricFamilySamples());
    }

    private static function metodo(string $metodo): string
    {
        $metodo = strtoupper($metodo);

        return in_array($metodo, self::METODOS, true) ? $metodo : self::METODO_DESCONOCIDO;
    }

    private static function ruta(?string $patron): string
    {
        if ($patron === null || $patron === '') {
            return self::RUTA_DESCONOCIDA;
        }

        return '/'.ltrim($patron, '/');
    }
}
