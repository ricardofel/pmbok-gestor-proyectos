<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AccionAuditoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de la bitácora (spec 002, FR-025). Si no son válidos, vuelve a la bitácora
 * sin filtros y con el error junto al campo.
 */
final class FiltrarAuditoriaRequest extends FormRequest
{
    protected $redirectRoute = 'auditoria.index';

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
            'autor' => ['nullable', 'string', 'max:40'],
            'accion' => ['nullable', Rule::enum(AccionAuditoria::class)],
            'entidad' => ['nullable', 'string', 'max:40'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ];
    }

    /**
     * @return array{autor: string|null, accion: string|null, entidad: string|null, desde: string|null, hasta: string|null}
     */
    public function filtros(): array
    {
        $valor = fn (string $campo): ?string => $this->filled($campo) ? $this->string($campo)->value() : null;

        return [
            'autor' => $valor('autor'),
            'accion' => $valor('accion'),
            'entidad' => $valor('entidad'),
            'desde' => $valor('desde'),
            'hasta' => $valor('hasta'),
        ];
    }
}
