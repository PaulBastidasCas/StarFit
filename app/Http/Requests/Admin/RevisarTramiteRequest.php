<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RevisarTramiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'aprobar'     => ['required', 'boolean'],
            'observacion' => ['nullable', 'string', 'max:500'],
            'exonerar'    => ['nullable', 'boolean'],
        ];
    }
}