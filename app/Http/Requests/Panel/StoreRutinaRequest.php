<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;

class StoreRutinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre'   => trim((string) $this->input('nombre')),
            'objetivo' => trim((string) $this->input('objetivo')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'cliente_id'              => ['required', 'integer', 'exists:clientes,id'],
            'nombre'                  => ['required', 'string', 'max:120'],
            'objetivo'                => ['nullable', 'string', 'max:255'],
            'semana_inicio'           => ['required', 'date', function (string $atributo, mixed $valor, \Closure $falla): void {
                $ts = strtotime((string) $valor);
                if ($ts !== false && (int) date('N', $ts) !== 1) {
                    $falla('La rutina debe iniciar un lunes.');
                }
            }],
            'duracion_semanas'        => ['required', 'integer', 'between:4,13'],
            'detalles'                => ['required', 'array', 'min:1'],
            'detalles.*.dia_semana'   => ['required', 'integer', 'between:1,7'],
            'detalles.*.ejercicio'    => ['required', 'string', 'max:120'],
            'detalles.*.series'       => ['required', 'integer', 'between:1,20'],
            'detalles.*.repeticiones' => ['required', 'integer', 'between:1,1000'],
        ];
    }
}