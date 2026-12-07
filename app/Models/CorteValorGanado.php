<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use Database\Factories\CorteValorGanadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Corte de valor ganado en una fecha (colección `cortes_evm`, spec 020). Guarda también el
 * BAC de esa fecha para que un cambio posterior no altere los cortes antiguos (research R5).
 * Los índices no se redondean: cada pantalla redondea a 2 decimales (research R1).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property Carbon $fecha_corte
 * @property float $bac
 * @property float $pv
 * @property float $ev
 * @property float $ac
 */
#[Fillable(['proyecto_id', 'fecha_corte', 'bac', 'pv', 'ev', 'ac'])]
class CorteValorGanado extends Model
{
    /** @use HasFactory<CorteValorGanadoFactory> */
    use HasFactory;

    use PerteneceAProyecto;

    protected $table = 'cortes_evm';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_corte' => 'date',
            'bac' => 'float',
            'pv' => 'float',
            'ev' => 'float',
            'ac' => 'float',
        ];
    }

    /**
     * Variación del costo: EV − AC.
     */
    public function cv(): float
    {
        return $this->ev - $this->ac;
    }

    /**
     * Variación del cronograma: EV − PV.
     */
    public function sv(): float
    {
        return $this->ev - $this->pv;
    }

    /**
     * Índice de desempeño del costo: EV ÷ AC, o null sin costo real.
     */
    public function cpi(): ?float
    {
        return self::esCero($this->ac) ? null : $this->ev / $this->ac;
    }

    /**
     * Índice de desempeño del cronograma: EV ÷ PV, o null sin valor planificado.
     */
    public function spi(): ?float
    {
        return self::esCero($this->pv) ? null : $this->ev / $this->pv;
    }

    /**
     * Estimación a la conclusión: BAC ÷ CPI, o null si el CPI no existe o es 0.
     */
    public function eac(): ?float
    {
        $cpi = $this->cpi();

        return $cpi === null || $cpi === 0.0 ? null : $this->bac / $cpi;
    }

    /**
     * Estimación hasta la conclusión: EAC − AC.
     */
    public function etc(): ?float
    {
        $eac = $this->eac();

        return $eac === null ? null : $eac - $this->ac;
    }

    /**
     * Variación a la conclusión: BAC − EAC.
     */
    public function vac(): ?float
    {
        $eac = $this->eac();

        return $eac === null ? null : $this->bac - $eac;
    }

    /**
     * Un divisor ausente (documento sin el campo) o 0 no se puede usar.
     */
    private static function esCero(?float $valor): bool
    {
        return $valor === null || $valor === 0.0;
    }
}
