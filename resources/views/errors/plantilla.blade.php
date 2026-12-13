{{-- Plantilla de las páginas de error: misma marca, mensaje claro y una salida. --}}
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    @include('partials.head')
    <title>{{ $titulo }} — StarFit</title>
</head>
<body class="flex min-h-full items-center justify-center px-4 py-16">
    <main class="w-full max-w-lg text-center">
        <a href="{{ url('/') }}" aria-label="StarFit, inicio"><x-logo alto="h-16" class="mx-auto" /></a>
        <p class="mt-10 font-display text-8xl leading-none tracking-wide texto-metal">{{ $codigo }}</p>
        <h1 class="mt-4 font-display text-3xl tracking-wide text-tiza uppercase">{{ $titulo }}</h1>
        <p class="mt-3 text-sm text-tiza-2">{{ $mensaje }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}" class="btn-primario">Ir al inicio</a>
            {{-- En 500 y 503 no se consulta al usuario: la base podría ser la que falló. --}}
            @if (! in_array($codigo, ['500', '503'], true) && auth()->check())
                <a href="{{ auth()->user()->rol?->nombre === 'cliente' ? route('portal.membresia') : route('panel.inicio') }}" class="btn-secundario">Volver a mi cuenta</a>
            @endif
        </div>
    </main>
</body>
</html>
