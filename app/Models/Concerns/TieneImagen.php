<?php

namespace App\Models\Concerns;

/**
 * @property string|null $imagen_public_id
 * @property string|null $imagen_url
 */
trait TieneImagen
{
    public function tieneImagen(): bool
    {
        return ! empty($this->imagen_public_id);
    }

    public function imagen(int $ancho = 400): string
    {
        if (! $this->tieneImagen()) {
            return asset(config('imagenes.por_defecto'));
        }

        $cloud = config('imagenes.cloud_name');

        if ($cloud) {
            return "https://res.cloudinary.com/{$cloud}/image/upload/f_auto,q_auto,w_{$ancho}/{$this->imagen_public_id}";
        }

        return $this->imagen_url ?? asset(config('imagenes.por_defecto'));
    }
}