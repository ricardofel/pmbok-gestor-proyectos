<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resultado de una comprobación del sistema. Se calcula en cada petición y no se guarda.
 */
final readonly class EstadoDelSistema
{
    public function __construct(
        public bool $baseDeDatosDisponible,
        public CarbonImmutable $comprobadoEn,
    ) {}

    public function funcionaTodo(): bool
    {
        return $this->baseDeDatosDisponible;
    }

    public function codigoHttp(): int
    {
        return $this->funcionaTodo()
            ? Response::HTTP_OK
            : Response::HTTP_SERVICE_UNAVAILABLE;
    }
}
