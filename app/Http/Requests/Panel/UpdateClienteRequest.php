<?php

namespace App\Http\Requests\Panel;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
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
        /** @var Cliente $cliente */
        $cliente = $this->route('cliente');

        return [
            'nombres'   => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'telefono'  => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 ()-]{6,19}$/'],
            'correo' => [
                'required',
                'email:rfc',
                'max:150',
                Rule::unique('usuarios', 'email')->ignore($cliente->usuario_id),
                Rule::unique('clientes', 'correo')->ignore($cliente->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'telefono.regex' => 'Ingrese un número de teléfono válido (7 a 20 dígitos).',
        ];
    }
}
