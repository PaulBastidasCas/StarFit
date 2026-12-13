@extends('layouts.publico')

@section('titulo', 'Planes y servicios — StarFit Exclusive Gym')
@section('descripcion', 'Planes de membresía de StarFit en Ibarra y todo lo que incluyen: musculación, clases, piscina, turco e hidromasaje.')

@section('contenido')
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <h1 class="font-display text-5xl tracking-wide uppercase sm:text-6xl"><span class="texto-metal">Planes y servicios</span></h1>
        <p class="mt-3 max-w-2xl text-sm text-tiza-2 sm:text-base">
            Todos los planes incluyen el área de musculación, tu rutina en el portal del cliente y las zonas húmedas gratis
            los <strong class="text-tiza">@include('publico.partials.dia-zonas-humedas')</strong>.
        </p>

        @if ($planes->isEmpty())
            <p class="mt-10 rounded-lg border border-dashed border-linea p-12 text-center text-sm text-cemento">
                No hay planes publicados en este momento. Pregunta en recepción por las tarifas vigentes.
            </p>
        @else
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($planes as $plan)
                    @include('publico.partials.tarjeta-plan', ['plan' => $plan])
                @endforeach
            </div>
        @endif
    </section>

    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-labelledby="titulo-servicios">
        <h2 id="titulo-servicios" class="font-display text-4xl tracking-wide text-tiza uppercase">Qué hay en el gimnasio</h2>
        <div class="mt-8">
            @include('publico.partials.servicios')
        </div>
    </section>
@endsection
