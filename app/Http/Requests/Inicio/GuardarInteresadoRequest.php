<?php

declare(strict_types=1);

namespace App\Http\Requests\Inicio;

use App\Enums\Nivel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un interesado del proyecto (spec 004, CU-14).
 */
final class GuardarInteresadoRequest extends FormRequest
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
            'rol' => ['required', 'string', 'max:80'],
            'poder' => ['required', Rule::enum(Nivel::class)],
            'interes' => ['required', Rule::enum(Nivel::class)],
            'estrategia' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array{nombre: string, rol: string, poder: string, interes: string, estrategia: string}
     */
    public function datos(): array
    {
        return [
            'nombre' => $this->string('nombre')->trim()->value(),
            'rol' => $this->string('rol')->trim()->value(),
            'poder' => $this->string('poder')->value(),
            'interes' => $this->string('interes')->value(),
            'estrategia' => $this->string('estrategia')->trim()->value(),
        ];
    }
}
