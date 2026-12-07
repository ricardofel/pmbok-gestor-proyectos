<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use App\Enums\DominioDesempeno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Entregable obligatorio nuevo de una fase (spec 003, FR-018; data-model.md,
 * PlantillaFase.entregables).
 */
final class GuardarEntregablePlantillaRequest extends FormRequest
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
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'dominios' => ['required', 'array', 'min:1'],
            'dominios.*' => [Rule::enum(DominioDesempeno::class)],
        ];
    }

    /**
     * @return list<DominioDesempeno>
     */
    public function dominiosElegidos(): array
    {
        /** @var list<string> $valores */
        $valores = array_values(array_unique((array) $this->input('dominios', [])));

        return array_map(DominioDesempeno::from(...), $valores);
    }
}
