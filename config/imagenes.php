<?php

return [
    'cloudinary_url' => env('CLOUDINARY_URL'),
    'cloud_name'     => env('CLOUDINARY_URL') ? parse_url(env('CLOUDINARY_URL'), PHP_URL_HOST) : null,
    'carpeta'        => env('CLOUDINARY_CARPETA', 'starfit'),
    'max_kb'         => (int) env('IMAGEN_MAX_KB', 2048),
    'por_defecto'    => 'img/sin-imagen.webp',
];