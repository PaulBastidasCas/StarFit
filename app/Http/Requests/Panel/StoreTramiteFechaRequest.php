<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class StoreTramiteFechaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'motivo' => trim((string) $this->input('motivo')),
        ]);
    }

    public function rules(): array
    {
        return [
            'cliente_id'             => ['required', 'integer', 'exists:clientes,id'],
            'fecha_nacimiento_nueva' => ['required', 'date', 'after:1900-01-01', 'before_or_equal:today'],
            'motivo'                 => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}