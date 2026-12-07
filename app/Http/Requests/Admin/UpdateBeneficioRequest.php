<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Beneficio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBeneficioRequest extends FormRequest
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
        /** @var Beneficio $beneficio */
        $beneficio = $this->route('beneficio');

        return [
            'nombre'         => ['required', 'string', 'max:100', Rule::unique('beneficios', 'nombre')->ignore($beneficio->id)],
            'descripcion'    => ['nullable', 'string', 'max:255'],
            'es_zona_humeda' => ['nullable', 'boolean'],
        ];
    }
}