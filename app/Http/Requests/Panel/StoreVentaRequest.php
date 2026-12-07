<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $referencia = trim((string) $this->input('referencia'));
        $observacion = trim((string) $this->input('observacion'));
        $clienteId = $this->input('cliente_id');

        $this->merge([
            'cliente_id'  => ($clienteId !== null && $clienteId !== '') ? $clienteId : null,
            'referencia'  => $referencia !== '' ? $referencia : null,
            'observacion' => $observacion !== '' ? $observacion : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'cliente_id'          => ['nullable', 'integer', 'exists:clientes,id'],
            'metodo_pago'         => ['required', 'string', 'in:efectivo,transferencia'],
            'referencia'          => ['nullable', 'required_if:metodo_pago,transferencia', 'string', 'max:100'],
            'observacion'         => ['nullable', 'string', 'max:255'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'distinct', 'exists:productos,id'],
            'items.*.cantidad'    => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'               => 'Debe agregar al menos un producto a la venta.',
            'items.*.producto_id.distinct' => 'No repita el mismo producto en varias líneas; sume su cantidad.',
        ];
    }
}