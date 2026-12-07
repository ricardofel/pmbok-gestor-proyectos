<?php

declare(strict_types=1);

/*
 * Umbrales por defecto de los semáforos del CMI (spec 005, research R2). Un valor
 * igual o mayor que el umbral cambia de color. La spec 010 (CU-06) los hará
 * configurables por el Superadmin; App\Services\Indicadores los lee siempre de aquí.
 */
return [
    'dias_en_fase' => ['amarillo' => 30, 'rojo' => 60],
    'dias_esperando_aprobacion' => ['amarillo' => 3, 'rojo' => 7],

    // CPI y SPI del valor ganado (spec 007, research R3): aquí es al revés, un índice
    // por debajo del umbral cambia de color. Los lee App\Services\ValorGanado.
    'indices_de_desempeno' => ['amarillo' => 0.95, 'rojo' => 0.90],
];
