<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePromocionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulo' => trim((string) $this->input('titulo')),
        ]);
    }

    public function rules(): array
    {
        return [
            'plan_id'       => ['nullable', 'integer', 'exists:planes,id'],
            'titulo'        => ['required', 'string', 'max:120'],
            'descripcion'   => ['nullable', 'string', 'max:500'],
            'condiciones'   => ['nullable', 'string', 'max:500'],
            'descuento_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fecha_inicio'  => ['required', 'date'],
            'fecha_fin'     => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'activa'        => ['nullable', 'boolean'],
        ];
    }
}