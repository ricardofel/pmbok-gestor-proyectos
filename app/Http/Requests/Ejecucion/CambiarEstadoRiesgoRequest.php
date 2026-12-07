<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use App\Enums\EstadoRiesgo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cerrar o reabrir un riesgo (spec 007, FR-013).
 */
final class CambiarEstadoRiesgoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['estado' => ['required', Rule::enum(EstadoRiesgo::class)]];
    }

    public function estado(): EstadoRiesgo
    {
        return $this->enum('estado', EstadoRiesgo::class) ?? EstadoRiesgo::Abierto;
    }
}
