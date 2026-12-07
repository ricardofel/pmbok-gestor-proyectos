<?php

declare(strict_types=1);

namespace App\Http\Requests\Proyectos;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del portafolio (spec 003, FR-005). Si no son válidos, vuelve al portafolio
 * sin filtros y con el error junto al campo.
 */
final class FiltrarPortafolioRequest extends FormRequest
{
    protected $redirectRoute = 'proyectos.index';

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
            'fase' => ['nullable', Rule::enum(Fase::class)],
            'gerente' => ['nullable', 'string', 'max:40'],
            'estado' => ['nullable', Rule::enum(EstadoProyecto::class)],
        ];
    }

    /**
     * @return array{fase: string|null, gerente: string|null, estado: string|null}
     */
    public function filtros(): array
    {
        $valor = fn (string $campo): ?string => $this->filled($campo) ? $this->string($campo)->value() : null;

        return ['fase' => $valor('fase'), 'gerente' => $valor('gerente'), 'estado' => $valor('estado')];
    }
}
