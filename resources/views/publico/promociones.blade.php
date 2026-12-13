@extends('layouts.publico')

@section('titulo', 'Promociones vigentes — StarFit Exclusive Gym')
@section('descripcion', 'Descuentos vigentes de StarFit Exclusive Gym en Ibarra.')

@section('contenido')
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <h1 class="font-display text-5xl tracking-wide uppercase sm:text-6xl"><span class="texto-metal">Promociones vigentes</span></h1>
        <p class="mt-3 max-w-2xl text-sm text-tiza-2 sm:text-base">
            Se aplican al inscribirte o renovar tu membresía en recepción.
        </p>

        @if ($promociones->isEmpty())
            <div class="mt-10 rounded-lg border border-dashed border-linea p-12 text-center text-sm text-cemento">
                Hoy no hay promociones activas. Revisa los
                <a href="{{ route('publico.servicios') }}" class="enlace">planes disponibles</a>.
            </div>
        @else
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($promociones as $promo)
                    @include('publico.partials.tarjeta-promocion', ['promo' => $promo])
                @endforeach
            </div>
        @endif
    </section>
@endsection
