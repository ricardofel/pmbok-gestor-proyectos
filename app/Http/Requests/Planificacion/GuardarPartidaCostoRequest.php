<?php

declare(strict_types=1);

namespace App\Http\Requests\Planificacion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Partida del presupuesto en la línea base de costo (spec 004, CU-16).
 */
final class GuardarPartidaCostoRequest extends FormRequest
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
            'concepto' => ['required', 'string', 'max:160'],
            'monto' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array{concepto: string, monto: float}
     */
    public function datos(): array
    {
        return [
            'concepto' => $this->string('concepto')->trim()->value(),
            'monto' => (float) $this->input('monto'),
        ];
    }
}
