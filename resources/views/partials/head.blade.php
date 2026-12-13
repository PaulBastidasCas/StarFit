{{-- Cabecera común de todas las páginas: metadatos, iconos y assets compilados por Vite. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0c0c0b">
<meta name="description" content="@yield('descripcion', 'StarFit Exclusive Gym en Ibarra: musculación, clases grupales, piscina, turco, hidromasaje y bailoterapia.')">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" href="{{ asset('img/icono-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
