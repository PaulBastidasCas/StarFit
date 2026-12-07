<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => preg_replace('/\s+/', ' ', trim((string) $this->input('nombre'))),
            'email'  => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        /** @var Usuario $usuario */
        $usuario = $this->route('usuario');

        return [
            'rol_id'   => ['required', 'integer', 'exists:roles,id'],
            'nombre'   => ['required', 'string', 'max:120'],
            'email'    => [
                'required',
                'email:rfc',
                'max:150',
                Rule::unique('usuarios', 'email')->ignore($usuario->id),
            ],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'activo'   => ['nullable', 'boolean'],
        ];
    }
}