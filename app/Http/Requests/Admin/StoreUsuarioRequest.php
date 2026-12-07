<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUsuarioRequest extends FormRequest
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
        return [
            'rol_id'   => ['required', 'integer', 'exists:roles,id'],
            'nombre'   => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email:rfc', 'max:150', 'unique:usuarios,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'activo'   => ['nullable', 'boolean'],
        ];
    }
}