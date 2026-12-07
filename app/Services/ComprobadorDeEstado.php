<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Log;
use LogicException;
use MongoDB\Driver\Exception\Exception as ExcepcionDeMongoDb;
use MongoDB\Laravel\Connection as ConexionMongoDb;

/**
 * Comprueba si la aplicación llega a MongoDB. Se ejecuta en cada llamada, sin caché.
 */
final class ComprobadorDeEstado
{
    private const CONEXION = 'mongodb';

    public function __construct(private readonly DatabaseManager $basesDeDatos) {}

    public function comprobar(): EstadoDelSistema
    {
        return new EstadoDelSistema(
            baseDeDatosDisponible: $this->baseDeDatosResponde(),
            comprobadoEn: CarbonImmutable::now(),
        );
    }

    private function baseDeDatosResponde(): bool
    {
        $conexion = $this->basesDeDatos->connection(self::CONEXION);

        if (! $conexion instanceof ConexionMongoDb) {
            throw new LogicException('La conexión "'.self::CONEXION.'" no usa el driver de MongoDB.');
        }

        try {
            $conexion->getDatabase()->command(['ping' => 1]);

            return true;
        } catch (ExcepcionDeMongoDb $excepcion) {
            // El detalle queda en el log del servidor; la página solo dice «no disponible».
            Log::warning('La base de datos no responde a la comprobación de estado.', [
                'excepcion' => $excepcion::class,
                'mensaje' => $excepcion->getMessage(),
            ]);

            return false;
        }
    }
}
