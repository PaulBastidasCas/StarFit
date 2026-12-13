@extends('layouts.publico')

@section('titulo', 'Horarios — StarFit Exclusive Gym')
@section('descripcion', 'Horarios de atención de StarFit Exclusive Gym en Ibarra y día de zonas húmedas gratis.')

@section('contenido')
    {{-- Horarios de atención: confirmar con el gimnasio antes de publicar. --}}
    @php
        $horarios = [
            ['Lunes a viernes', '06:00 – 22:00'],
            ['Sábados', '07:00 – 18:00'],
            ['Domingos y feriados', '08:00 – 13:00'],
        ];
    @endphp

    <section class="mx-auto max-w-5xl px-4 py-14 sm:px-6 lg:px-8">
        <h1 class="font-display text-5xl tracking-wide uppercase sm:text-6xl"><span class="texto-metal">Horarios</span></h1>
        <p class="mt-3 max-w-2xl text-sm text-tiza-2 sm:text-base">Entrena antes o después de clases o del trabajo.</p>

        <div class="mt-10 grid gap-6 md:grid-cols-2">
            <div class="tarjeta">
                <div class="flex items-center gap-3">
                    <x-icono nombre="reloj" class="h-6 w-6 text-cromo" />
                    <h2 class="font-display text-2xl tracking-wide text-tiza uppercase">Gimnasio</h2>
                </div>
                <dl class="mt-5 divide-y divide-linea-suave text-sm">
                    @foreach ($horarios as [$dias, $horas])
                        <div class="flex justify-between py-3">
                            <dt class="text-tiza-2">{{ $dias }}</dt>
                            <dd class="font-semibold text-tiza tabular-nums">{{ $horas }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="tarjeta">
                <div class="flex items-center gap-3">
                    <x-icono nombre="vapor" class="h-6 w-6 text-agua" />
                    <h2 class="font-display text-2xl tracking-wide text-tiza uppercase">Zonas húmedas</h2>
                </div>
                <p class="mt-5 text-sm text-tiza-2">
                    Piscina, turco e hidromasaje gratis para clientes activos
                    <strong class="text-tiza">todos los @include('publico.partials.dia-zonas-humedas')</strong>, dentro del horario del gimnasio.
                </p>
                <p class="mt-3 text-sm text-cemento">
                    Si tu plan incluye zonas húmedas, puedes usarlas también los demás días según sus condiciones.
                </p>
            </div>
        </div>

        <p class="mt-8 flex gap-2 text-sm text-tiza-2">
            <x-icono nombre="ubicacion" class="mt-0.5 h-4 w-4 shrink-0 text-cemento" />
            Rosa Andrade de Larrea y Hugo Guzmán Lara (Quinta San Rafaelos), Ibarra
        </p>
    </section>
@endsection
