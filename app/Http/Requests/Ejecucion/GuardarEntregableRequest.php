<?php

declare(strict_types=1);

namespace App\Http\Requests\Ejecucion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta de un entregable para el cliente (spec 007, FR-011).
 */
final class GuardarEntregableRequest extends FormRequest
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
        return ['nombre' => ['required', 'string', 'max:200']];
    }

    public function nombre(): string
    {
        return $this->string('nombre')->trim()->value();
    }
}
