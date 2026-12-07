<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use LogicException;
use MongoDB\Laravel\Connection as ConexionMongoDb;

/**
 * Deja la base de datos de pruebas vacía antes de cada prueba (spec 002, research R7).
 *
 * La primera vez en cada archivo crea las colecciones y los índices con migrate:fresh;
 * después vacía las colecciones sin borrarlas, para conservar los índices. No se usa
 * RefreshDatabase porque envuelve cada prueba en una transacción, y MongoDB sin
 * replica set no las admite (P-09).
 */
trait VaciaLaBaseDeDatos
{
    private static bool $baseDeDatosMigrada = false;

    protected function setUpVaciaLaBaseDeDatos(): void
    {
        if (config('database.connections.mongodb.database') !== 'pmbok_test') {
            throw new LogicException('Las pruebas solo vacían la base de datos pmbok_test.');
        }

        if (! self::$baseDeDatosMigrada) {
            $this->artisan('migrate:fresh', ['--force' => true]);
            self::$baseDeDatosMigrada = true;
        }

        /** @var ConexionMongoDb $conexion */
        $conexion = DB::connection('mongodb');
        $baseDeDatos = $conexion->getDatabase();

        foreach ($baseDeDatos->listCollectionNames() as $coleccion) {
            if ($coleccion !== 'migrations') {
                $baseDeDatos->selectCollection($coleccion)->deleteMany([]);
            }
        }
    }
}
