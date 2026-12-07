<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImagenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = config('imagenes.max_kb', 2048);

        return [
            'imagen' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.required' => 'Seleccione una imagen.',
            'imagen.image'    => 'El archivo debe ser una imagen válida.',
            'imagen.mimes'    => 'Formatos permitidos: JPG, JPEG, PNG o WEBP.',
            'imagen.max'      => 'La imagen no puede superar los 2 MB.',
        ];
    }
}