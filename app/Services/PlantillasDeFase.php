<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\DominioDesempeno;
use App\Enums\Fase;
use App\Models\PlantillaFase;
use App\Models\Usuario;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Entregables obligatorios configurables de cada fase (spec 003, CU-05, FR-018 a FR-020).
 * Los cambios solo afectan a las fases que empiecen después (research R2).
 */
final class PlantillasDeFase
{
    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * @return list<array{clave: string, nombre: string, dominios: list<string>}>
     */
    public function entregablesDe(Fase $fase): array
    {
        return PlantillaFase::query()->where('fase', $fase->value)->first()->entregables ?? [];
    }

    /**
     * @param  list<DominioDesempeno>  $dominios
     *
     * @throws ValidationException si el nombre no da una clave o ya hay un entregable con ese nombre en la fase
     */
    public function agregar(Usuario $autor, Fase $fase, string $nombre, array $dominios): void
    {
        $antes = $this->entregablesDe($fase);
        $clave = Str::slug($nombre);

        if ($clave === '') {
            throw ValidationException::withMessages(['nombre' => 'El nombre debe tener al menos una letra o un número.']);
        }

        if (in_array($clave, array_column($antes, 'clave'), true)) {
            throw ValidationException::withMessages(['nombre' => 'Ya hay un entregable con ese nombre en esta fase.']);
        }

        $despues = [...$antes, [
            'clave' => $clave,
            'nombre' => $nombre,
            'dominios' => array_map(fn (DominioDesempeno $dominio): string => $dominio->value, $dominios),
        ]];

        $this->guardar($autor, $fase, $antes, $despues);
    }

    /**
     * @return bool false si la fase no tiene ese entregable
     */
    public function quitar(Usuario $autor, Fase $fase, string $clave): bool
    {
        $antes = $this->entregablesDe($fase);
        $despues = array_values(array_filter($antes, fn (array $entregable): bool => $entregable['clave'] !== $clave));

        if (count($despues) === count($antes)) {
            return false;
        }

        $this->guardar($autor, $fase, $antes, $despues);

        return true;
    }

    /**
     * @param  list<array{clave: string, nombre: string, dominios: list<string>}>  $antes
     * @param  list<array{clave: string, nombre: string, dominios: list<string>}>  $despues
     */
    private function guardar(Usuario $autor, Fase $fase, array $antes, array $despues): void
    {
        PlantillaFase::query()->updateOrCreate(['fase' => $fase->value], ['entregables' => $despues]);

        $this->auditoria->registrar(
            AccionAuditoria::Edicion,
            'plantilla_fase',
            $fase->value,
            ['entregables' => array_column($antes, 'nombre')],
            ['entregables' => array_column($despues, 'nombre')],
            $autor,
        );
    }
}
