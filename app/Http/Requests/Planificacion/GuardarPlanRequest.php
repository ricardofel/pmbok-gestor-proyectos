<?php

declare(strict_types=1);

namespace App\Http\Requests\Planificacion;

use App\Enums\EnfoqueDesarrollo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Plan del proyecto: enfoque de desarrollo, comunicaciones y criterios de calidad (spec 004, CU-16).
 */
final class GuardarPlanRequest extends FormRequest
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
            'enfoque' => ['required', Rule::enum(EnfoqueDesarrollo::class)],
            'plan_comunicaciones' => ['required', 'string', 'max:2000'],
            'criterios_calidad' => ['required', 'string', 'max:3000'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validador): void {
            if (! $validador->errors()->has('criterios_calidad') && $this->criterios() === []) {
                $validador->errors()->add('criterios_calidad', 'Indica al menos un criterio de calidad.');
            }
        }];
    }

    /**
     * @return list<string>
     */
    public function criterios(): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $this->string('criterios_calidad')->value()) ?: [];

        return array_values(array_filter(
            array_map(static fn (string $linea): string => trim($linea), $lineas),
            static fn (string $linea): bool => $linea !== '',
        ));
    }

    /**
     * @return array{enfoque: string, plan_comunicaciones: string, criterios_calidad: list<string>}
     */
    public function datos(): array
    {
        return [
            'enfoque' => $this->string('enfoque')->value(),
            'plan_comunicaciones' => $this->string('plan_comunicaciones')->trim()->value(),
            'criterios_calidad' => $this->criterios(),
        ];
    }
}
