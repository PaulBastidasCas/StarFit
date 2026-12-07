<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => trim((string) $this->input('nombre')),
        ]);
    }

    public function rules(): array
    {
        /** @var Plan $plan */
        $plan = $this->route('plan');

        return [
            'nombre'        => ['required', 'string', 'max:100', Rule::unique('planes', 'nombre')->ignore($plan->id)],
            'descripcion'   => ['nullable', 'string', 'max:500'],
            'duracion_dias' => ['required', 'integer', 'min:1'],
            'precio'        => ['required', 'numeric', 'gt:0'],
            'activo'        => ['nullable', 'boolean'],
            'beneficios'    => ['nullable', 'array'],
            'beneficios.*'  => ['integer', 'exists:beneficios,id'],
        ];
    }
}