<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class CerrarTurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $observacion = trim((string) $this->input('observacion'));

        $this->merge([
            'observacion' => $observacion !== '' ? $observacion : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'efectivo_contado' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'observacion'      => ['nullable', 'string', 'max:500'],
        ];
    }
}