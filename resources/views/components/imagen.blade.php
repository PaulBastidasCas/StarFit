@props([
    'modelo' => null,
    'publicId' => null,
    'alt' => '',
    'ancho' => 400,
    'class' => '',
])

@php
    $cloud = config('imagenes.cloud_name');
    $pid = $modelo?->imagen_public_id ?? $publicId;
    $porDefecto = asset(config('imagenes.por_defecto'));

    if ($pid && $cloud) {
        $src = "https://res.cloudinary.com/{$cloud}/image/upload/f_auto,q_auto,w_{$ancho}/{$pid}";
        $src200 = "https://res.cloudinary.com/{$cloud}/image/upload/f_auto,q_auto,w_200/{$pid}";
        $src800 = "https://res.cloudinary.com/{$cloud}/image/upload/f_auto,q_auto,w_800/{$pid}";
    } else {
        $src = $modelo ? $modelo->imagen($ancho) : $porDefecto;
        $src200 = null;
        $src800 = null;
    }
@endphp

<img
    src="{{ $src }}"
    @if($src200 && $src800)
        srcset="{{ $src200 }} 200w, {{ $src800 }} 800w"
        sizes="(max-width: 640px) 200px, 800px"
    @endif
    alt="{{ $alt }}"
    loading="lazy"
    {{ $attributes->merge(['class' => $class]) }}
/>