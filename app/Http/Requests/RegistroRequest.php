<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombres'   => preg_replace('/\s+/', ' ', trim((string) $this->input('nombres'))),
            'apellidos' => preg_replace('/\s+/', ' ', trim((string) $this->input('apellidos'))),
            'telefono'  => trim((string) $this->input('telefono')),
            'email'     => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombres'          => ['required', 'string', 'max:80'],
            'apellidos'        => ['required', 'string', 'max:80'],
            'telefono'         => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 ()-]{6,19}$/'],
            'email'            => ['required', 'email:rfc', 'max:150'],
            'fecha_nacimiento' => ['required', 'date', 'after:1900-01-01', 'before_or_equal:today'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'telefono.regex'                   => 'Ingrese un número de teléfono válido (7 a 20 dígitos).',
            'fecha_nacimiento.after'           => 'La fecha de nacimiento debe ser posterior a 1900-01-01.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ];
    }
}