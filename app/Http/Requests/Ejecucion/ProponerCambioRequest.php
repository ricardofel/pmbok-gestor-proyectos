<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use App\Enums\TipoLineaBase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Propuesta de una solicitud de cambio (spec 007, FR-008). El contenido lo convierte
 * `ContenidoDeLineaBase`, que dice qué línea falla.
 */
final class ProponerCambioRequest extends FormRequest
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
            'tipo_linea_base' => ['required', Rule::enum(TipoLineaBase::class)],
            'descripcion' => ['required', 'string', 'max:200'],
            'justificacion' => ['required', 'string', 'max:2000'],
            'analisis_impacto' => ['required', 'string', 'max:2000'],
            'contenido' => ['required', 'string', 'max:10000'],
        ];
    }

    public function tipo(): TipoLineaBase
    {
        return $this->enum('tipo_linea_base', TipoLineaBase::class) ?? TipoLineaBase::Alcance;
    }

    /**
     * @return array{descripcion: string, justificacion: string, analisis_impacto: string}
     */
    public function textos(): array
    {
        return [
            'descripcion' => $this->string('descripcion')->trim()->value(),
            'justificacion' => $this->string('justificacion')->trim()->value(),
            'analisis_impacto' => $this->string('analisis_impacto')->trim()->value(),
        ];
    }

    public function contenido(): string
    {
        return $this->string('contenido')->value();
    }
}
