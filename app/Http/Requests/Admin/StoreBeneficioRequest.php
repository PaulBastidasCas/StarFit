<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBeneficioRequest extends FormRequest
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
        return [
            'nombre'         => ['required', 'string', 'max:100', 'unique:beneficios,nombre'],
            'descripcion'    => ['nullable', 'string', 'max:255'],
            'es_zona_humeda' => ['nullable', 'boolean'],
        ];
    }
}