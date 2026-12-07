<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento de una colección propia de un proyecto (spec 020, ADR-002): lleva `proyecto_id`.
 */
trait PerteneceAProyecto
{
    /**
     * @return BelongsTo<Proyecto, $this>
     */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }
}
