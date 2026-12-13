<!DOCTYPE html>
<html lang="es" class="h-full scroll-smooth">
<head>
    @include('partials.head')
    <title>@yield('titulo', 'StarFit Exclusive Gym — Ibarra')</title>
</head>
<body class="flex min-h-full flex-col">
    @php
        $usuario = auth()->user();
        $rolNombre = is_object($usuario?->rol) ? $usuario->rol->nombre : $usuario?->rol;
        $rutaCuenta = $rolNombre === 'cliente' ? route('portal.membresia') : route('panel.inicio');
        $enlaces = [
            'publico.inicio' => 'Inicio',
            'publico.servicios' => 'Planes y servicios',
            'publico.promociones' => 'Promociones',
            'publico.horarios' => 'Horarios',
        ];
    @endphp

    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-metal focus:px-4 focus:py-2 focus:text-sm focus:font-bold">
        Saltar al contenido
    </a>

    <header class="sticky top-0 z-30 border-b border-linea-suave bg-negro/90 backdrop-blur">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('publico.inicio') }}" aria-label="StarFit, inicio">
                <x-logo alto="h-14" />
            </a>

            <nav class="hidden items-center gap-8 md:flex" aria-label="Principal">
                @foreach ($enlaces as $ruta => $texto)
                    <a href="{{ route($ruta) }}" @class(['nav-publico-activo' => request()->routeIs($ruta), 'nav-publico' => ! request()->routeIs($ruta)])
                       @if (request()->routeIs($ruta)) aria-current="page" @endif>{{ $texto }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-4 md:flex">
                @auth
                    <a href="{{ $rutaCuenta }}" class="btn-primario">
                        {{ $rolNombre === 'cliente' ? 'Mi cuenta' : 'Ir al panel' }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="nav-publico">Iniciar sesión</a>
                    <a href="{{ route('registro.create') }}" class="btn-primario">Inscribirme</a>
                @endauth
            </div>

            <button type="button" data-alternar="#menu-publico-movil" aria-controls="menu-publico-movil" aria-expanded="false"
                    class="inline-flex items-center justify-center rounded-md border border-linea p-2 text-tiza-2 hover:bg-panel-2 md:hidden"
                    aria-label="Abrir menú">
                <x-icono nombre="menu" class="h-5 w-5" />
            </button>
        </div>

        <div id="menu-publico-movil" class="hidden border-t border-linea-suave bg-negro px-4 py-4 md:hidden">
            <nav class="flex flex-col space-y-1 text-sm font-medium" aria-label="Principal (móvil)">
                @foreach ($enlaces as $ruta => $texto)
                    <a href="{{ route($ruta) }}" class="menu-publico-movil-item">{{ $texto }}</a>
                @endforeach
                <div class="grid grid-cols-2 gap-2 border-t border-linea-suave pt-3">
                    @auth
                        <a href="{{ $rutaCuenta }}" class="btn-primario col-span-2">{{ $rolNombre === 'cliente' ? 'Mi cuenta' : 'Ir al panel' }}</a>
                    @else
                        <a href="{{ route('login') }}" class="btn-secundario">Iniciar sesión</a>
                        <a href="{{ route('registro.create') }}" class="btn-primario">Inscribirme</a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main id="contenido" class="flex-1">
        @if (session('exito') || session('error') || session('aviso') || session('status') || $errors->any())
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                @include('partials.alertas')
            </div>
        @endif

        @yield('contenido')
    </main>

    <footer class="mt-20 border-t border-linea-suave bg-negro">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.2fr_1fr_1fr] lg:px-8">
            <div>
                <x-logo alto="h-14" />
                <p class="mt-4 max-w-xs text-sm text-cemento">Da el primer paso. Nosotros te acompañamos.</p>
            </div>

            <div class="text-sm">
                <h2 class="font-display text-lg tracking-wide text-tiza uppercase">Dónde estamos</h2>
                <p class="mt-3 flex gap-2 text-tiza-2">
                    <x-icono nombre="ubicacion" class="mt-0.5 h-4 w-4 shrink-0 text-cemento" />
                    <span>Rosa Andrade de Larrea y Hugo Guzmán Lara<br>Quinta San Rafaelos, Ibarra, Ecuador</span>
                </p>
                <a href="https://www.google.com/maps/search/?api=1&query=Rosa+Andrade+de+Larrea+y+Hugo+Guzm%C3%A1n+Lara+Ibarra+Ecuador"
                   class="enlace-sm mt-3 inline-block" target="_blank" rel="noopener">Abrir en Google Maps</a>
            </div>

            <div class="text-sm">
                <h2 class="font-display text-lg tracking-wide text-tiza uppercase">El gimnasio</h2>
                <ul class="mt-3 space-y-2 text-tiza-2">
                    @foreach ($enlaces as $ruta => $texto)
                        <li><a href="{{ route($ruta) }}" class="hover:text-tiza">{{ $texto }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="border-t border-linea-suave">
            <p class="mx-auto max-w-7xl px-4 py-5 text-xs text-cemento sm:px-6 lg:px-8">© {{ now()->year }} StarFit Exclusive Gym · Ibarra</p>
        </div>
    </footer>
</body>
</html>
