<?php

declare(strict_types=1);

namespace App\Http\Requests\Cierre;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Informe final del proyecto frente a las líneas base (spec 009, CU-29).
 */
final class GuardarInformeFinalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'comparacion_alcance' => ['required', 'string', 'max:2000'],
            'comparacion_plazo' => ['required', 'string', 'max:2000'],
            'comparacion_costo' => ['required', 'string', 'max:2000'],
            'comparacion_calidad' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array{comparacion_alcance: string, comparacion_plazo: string, comparacion_costo: string, comparacion_calidad: string}
     */
    public function datos(): array
    {
        return [
            'comparacion_alcance' => $this->string('comparacion_alcance')->trim()->value(),
            'comparacion_plazo' => $this->string('comparacion_plazo')->trim()->value(),
            'comparacion_costo' => $this->string('comparacion_costo')->trim()->value(),
            'comparacion_calidad' => $this->string('comparacion_calidad')->trim()->value(),
        ];
    }
}
