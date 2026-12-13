@extends('layouts.publico')

@section('titulo', 'StarFit Exclusive Gym — Más que un gimnasio, somos una familia')

@section('contenido')
    {{-- Portada: el lema del gimnasio en la tipografía del logo y una foto real de entrenamiento --}}
    <section class="relative overflow-hidden border-b border-linea-suave bg-negro">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:px-8 lg:py-20">
            <div>
                <h1 class="font-display text-5xl leading-[0.95] tracking-wide uppercase sm:text-7xl">
                    <span class="texto-metal">Más que un gimnasio,</span><br>
                    <span class="text-tiza">somos una familia.</span>
                </h1>
                <p class="mt-6 max-w-xl text-base text-tiza-2 sm:text-lg">
                    Disciplina, comunidad, bienestar y resultados en Ibarra: entrena con un plan hecho para ti y termina el día en la piscina o el turco.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ auth()->user()->rol?->nombre === 'cliente' ? route('portal.membresia') : route('panel.inicio') }}" class="btn-primario px-7 py-3.5 text-sm">
                            {{ auth()->user()->rol?->nombre === 'cliente' ? 'Ver mi membresía' : 'Ir al panel' }}
                        </a>
                    @else
                        <a href="{{ route('registro.create') }}" class="btn-primario px-7 py-3.5 text-sm">Da el primer paso</a>
                    @endauth
                    <a href="{{ route('publico.servicios') }}" class="btn-secundario px-7 py-3.5 text-sm">Ver planes y precios</a>
                </div>
            </div>

            <figure class="relative mx-auto w-full max-w-sm lg:max-w-none">
                <div class="overflow-hidden rounded-lg border border-linea [clip-path:polygon(12%_0,100%_0,100%_88%,88%_100%,0_100%,0_12%)]">
                    <picture>
                        <source srcset="{{ asset('img/entrenamiento.webp') }}" type="image/webp">
                        <img src="{{ asset('img/entrenamiento.jpg') }}" width="604" height="800" fetchpriority="high"
                             alt="Entrenador de StarFit acompañando a un cliente en la máquina de bíceps"
                             class="aspect-[4/5] w-full object-cover grayscale-[35%] contrast-110">
                    </picture>
                </div>
            </figure>
        </div>
    </section>

    {{-- Servicios --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8" aria-labelledby="titulo-servicios">
        <h2 id="titulo-servicios" class="font-display text-4xl tracking-wide text-tiza uppercase">Todo en un solo lugar</h2>
        <p class="mt-2 max-w-2xl text-sm text-cemento">Tu membresía incluye el gimnasio y el acceso a las zonas húmedas según tu plan.</p>
        <div class="mt-8">
            @include('publico.partials.servicios')
        </div>
    </section>

    {{-- Planes --}}
    <section class="border-y border-linea-suave bg-negro/40 py-16" aria-labelledby="titulo-planes">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <h2 id="titulo-planes" class="font-display text-4xl tracking-wide text-tiza uppercase">Planes de membresía</h2>
                    <p class="mt-2 text-sm text-cemento">Elige cuánto tiempo quieres entrenar; el precio queda fijo al inscribirte.</p>
                </div>
                <a href="{{ route('publico.servicios') }}" class="enlace text-sm">Comparar todos los planes</a>
            </div>

            @if ($planes->isEmpty())
                <p class="mt-8 rounded-lg border border-dashed border-linea p-10 text-center text-sm text-cemento">
                    Pronto publicaremos los planes. Mientras tanto, acércate a recepción.
                </p>
            @else
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($planes->take(3) as $plan)
                        @include('publico.partials.tarjeta-plan', ['plan' => $plan])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Promociones vigentes --}}
    @if ($promociones->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8" aria-labelledby="titulo-promociones">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <h2 id="titulo-promociones" class="font-display text-4xl tracking-wide text-tiza uppercase">Promociones del mes</h2>
                <a href="{{ route('publico.promociones') }}" class="enlace text-sm">Ver todas las promociones</a>
            </div>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ($promociones as $promo)
                    @include('publico.partials.tarjeta-promocion', ['promo' => $promo])
                @endforeach
            </div>
        </section>
    @endif

    {{-- Cierre: dónde estamos --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-8 rounded-lg border border-linea-suave bg-panel p-8 md:grid-cols-[1fr_auto] md:items-center">
            <div>
                <h2 class="font-display text-3xl tracking-wide text-tiza uppercase">Da el primer paso. Nosotros te acompañamos.</h2>
                <p class="mt-3 flex gap-2 text-sm text-tiza-2">
                    <x-icono nombre="ubicacion" class="mt-0.5 h-4 w-4 shrink-0 text-cemento" />
                    Rosa Andrade de Larrea y Hugo Guzmán Lara (Quinta San Rafaelos), Ibarra
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('publico.horarios') }}" class="btn-secundario">Ver horarios</a>
                @guest
                    <a href="{{ route('registro.create') }}" class="btn-primario">Inscribirme</a>
                @endguest
            </div>
        </div>
    </section>
@endsection
