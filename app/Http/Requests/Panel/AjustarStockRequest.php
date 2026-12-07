<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class AjustarStockRequest extends FormRequest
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
            'cantidad' => ['required', 'integer', 'not_in:0'],
            'motivo'   => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'cantidad.not_in' => 'La cantidad de ajuste debe ser positiva (ingreso) o negativa (egreso), distinta de cero.',
        ];
    }
}