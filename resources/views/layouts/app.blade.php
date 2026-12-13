<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    @include('partials.head')
    <title>@yield('titulo', 'Panel — StarFit')</title>
</head>
<body class="h-full">
    @php
        $usuario = auth()->user();
        $rol = is_object($usuario?->rol) ? $usuario->rol->nombre : ($usuario?->rol ?? '');
        $esStaff = in_array($rol, ['entrenador', 'encargado', 'admin'], true);
        $esOperativo = in_array($rol, ['encargado', 'admin'], true);
        $esAdmin = $rol === 'admin';

        $itemClase = fn (string $patron): string => request()->routeIs($patron) ? 'menu-item-activo' : 'menu-item';
    @endphp

    <div class="flex min-h-full">
        <!-- Backdrop móvil -->
        <div id="sidebar-backdrop" data-accion="menu-lateral" class="fixed inset-0 z-30 hidden bg-negro/60 lg:hidden"></div>

        <!-- Sidebar -->
        <aside id="sidebar-principal" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-linea-suave bg-negro text-tiza transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex h-20 items-center justify-between border-b border-linea-suave px-5">
                <a href="{{ $rol === 'cliente' ? route('portal.membresia') : route('panel.inicio') }}" aria-label="Inicio del panel">
                    <x-logo alto="h-11" />
                </a>
                <button type="button" data-accion="menu-lateral" class="text-cemento hover:text-tiza lg:hidden" aria-label="Cerrar menú">
                    <x-icono nombre="cerrar" class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
                @if ($rol === 'cliente')
                    <div>
                        <p class="menu-grupo">Mi cuenta</p>
                        <div class="mt-2 space-y-1">
                            <a href="{{ route('portal.membresia') }}" class="{{ $itemClase('portal.membresia') }}">Mi membresía</a>
                            <a href="{{ route('portal.rutina') }}" class="{{ $itemClase('portal.rutina') }}">Mi rutina</a>
                            <a href="{{ route('portal.asistencias') }}" class="{{ $itemClase('portal.asistencias') }}">Mis asistencias</a>
                            <a href="{{ route('portal.pagos') }}" class="{{ $itemClase('portal.pagos') }}">Historial de pagos</a>
                            <a href="{{ route('portal.compras') }}" class="{{ $itemClase('portal.compras') }}">Mis compras</a>
                        </div>
                    </div>
                @endif

                @if ($esStaff)
                    <div>
                        <p class="menu-grupo">Operación</p>
                        <div class="mt-2 space-y-1">
                            <a href="{{ route('panel.asistencia.hoy') }}" class="{{ $itemClase('panel.asistencia.*') }}">Asistencia del día</a>
                            <a href="{{ route('panel.clientes.index') }}" class="{{ $itemClase('panel.clientes.*') }}">Clientes</a>
                            <a href="{{ route('panel.rutinas.index') }}" class="{{ $itemClase('panel.rutinas.*') }}">Rutinas</a>
                            <a href="{{ route('panel.alertas.cumpleanos') }}" class="{{ $itemClase('panel.alertas.cumpleanos') }}">Cumpleaños</a>
                        </div>
                    </div>
                @endif

                @if ($esOperativo)
                    <div>
                        <p class="menu-grupo">Recepción y Caja</p>
                        <div class="mt-2 space-y-1">
                            <a href="{{ route('panel.membresias.index') }}" class="{{ $itemClase('panel.membresias.*') }}">Membresías</a>
                            <a href="{{ route('panel.tramites.index') }}" class="{{ $itemClase('panel.tramites.*') }}">Trámites de fecha</a>
                            <a href="{{ route('panel.ventas.index') }}" class="{{ $itemClase('panel.ventas.*') }}">Ventas POS</a>
                            <a href="{{ route('panel.productos.index') }}" class="{{ $itemClase('panel.productos.*') }}">Productos</a>
                            <a href="{{ route('panel.caja.index') }}" class="{{ $itemClase('panel.caja.*') }}">Turno de caja</a>
                            <a href="{{ route('panel.alertas.vencimientos') }}" class="{{ $itemClase('panel.alertas.vencimientos') }}">Alertas vencimiento</a>
                        </div>
                    </div>
                @endif

                @if ($esAdmin)
                    <div>
                        <p class="menu-grupo">Administración</p>
                        <div class="mt-2 space-y-1">
                            <a href="{{ route('admin.usuarios.index') }}" class="{{ $itemClase('admin.usuarios.*') }}">Usuarios</a>
                            <a href="{{ route('admin.planes.index') }}" class="{{ $itemClase('admin.planes.*') }}">Planes</a>
                            <a href="{{ route('admin.beneficios.index') }}" class="{{ $itemClase('admin.beneficios.*') }}">Beneficios</a>
                            <a href="{{ route('admin.promociones.index') }}" class="{{ $itemClase('admin.promociones.*') }}">Promociones</a>
                            <a href="{{ route('admin.revisiones.index') }}" class="{{ $itemClase('admin.revisiones.*') }}">Revisiones</a>
                            <a href="{{ route('admin.informes.caja') }}" class="{{ $itemClase('admin.informes.caja') }}">Informes de caja</a>
                            <a href="{{ route('admin.parametros.index') }}" class="{{ $itemClase('admin.parametros.*') }}">Parámetros</a>
                        </div>
                    </div>
                @endif
            </nav>

            <div class="border-t border-linea p-4">
                <a href="{{ route('publico.inicio') }}" class="mb-2 block rounded-md px-3 py-1.5 text-xs font-medium text-cemento hover:bg-panel-2 hover:text-tiza">
                    Ver sitio público
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-md border border-linea-suave px-3 py-2 text-left text-xs font-semibold text-tiza-2 transition hover:border-peligro/50 hover:text-peligro">
                        <x-icono nombre="salir" class="h-4 w-4" />
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </aside>

        <!-- Contenido principal -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-20 items-center justify-between border-b border-linea-suave bg-fondo/90 px-4 backdrop-blur sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" data-accion="menu-lateral" aria-controls="sidebar-principal" aria-expanded="false" class="rounded-md border border-linea p-2 text-tiza-2 hover:bg-panel-2 lg:hidden" aria-label="Abrir menú">
                        <x-icono nombre="menu" class="h-5 w-5" />
                    </button>
                    <h1 class="titulo-pagina truncate text-2xl sm:text-3xl">@yield('encabezado', 'Panel')</h1>
                </div>

                <div class="flex items-center gap-3 text-right">
                    <div class="hidden sm:block">
                        <p class="text-xs font-semibold text-tiza">{{ $usuario?->nombre }}</p>
                        <p class="text-[11px] font-medium text-cemento capitalize">{{ $rol }}</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-linea bg-panel-3 text-xs font-bold text-tiza" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr((string) $usuario?->nombre, 0, 2)) }}
                    </span>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-7xl">
                    @include('partials.alertas')
                    @yield('contenido')
                </div>
            </main>
        </div>
    </div>

</body>
</html>
