<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreClienteRequest extends FormRequest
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
            'correo'    => mb_strtolower(trim((string) $this->input('correo'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombres'                     => ['required', 'string', 'max:80'],
            'apellidos'                   => ['required', 'string', 'max:80'],
            'fecha_nacimiento'            => ['required', 'date', 'after:1900-01-01', 'before_or_equal:today'],
            'fecha_nacimiento_verificada' => ['nullable', 'boolean'],
            'telefono'                    => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 ()-]{6,19}$/'],
            'correo'                      => ['required', 'email:rfc', 'max:150', 'unique:usuarios,email', 'unique:clientes,correo'],
            'password'                    => ['nullable', 'confirmed', Password::min(8)],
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
