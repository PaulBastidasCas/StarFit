<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class StoreMembresiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $referencia = trim((string) $this->input('referencia'));
        $observacion = trim((string) $this->input('observacion'));

        $this->merge([
            'referencia'  => $referencia !== '' ? $referencia : null,
            'observacion' => $observacion !== '' ? $observacion : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'cliente_id'   => ['required', 'integer', 'exists:clientes,id'],
            'plan_id'      => ['required', 'integer', 'exists:planes,id'],
            'monto_pagado' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'metodo_pago'  => ['required', 'string', 'in:efectivo,transferencia'],
            'referencia'   => ['nullable', 'required_if:metodo_pago,transferencia', 'string', 'max:100'],
            'observacion'  => ['nullable', 'string', 'max:255'],
        ];
    }
}