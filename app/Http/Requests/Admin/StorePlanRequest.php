<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePlanRequest extends FormRequest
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
            'nombre'        => ['required', 'string', 'max:100', 'unique:planes,nombre'],
            'descripcion'   => ['nullable', 'string', 'max:500'],
            'duracion_dias' => ['required', 'integer', 'min:1'],
            'precio'        => ['required', 'numeric', 'gt:0'],
            'activo'        => ['nullable', 'boolean'],
            'beneficios'    => ['nullable', 'array'],
            'beneficios.*'  => ['integer', 'exists:beneficios,id'],
        ];
    }
}