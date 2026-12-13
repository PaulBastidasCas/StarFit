{{-- Tarjeta de una promoción vigente ($promo viene de vw_promociones_vigentes). --}}
@php
    $descuento = rtrim(rtrim(number_format((float) $promo->descuento_pct, 2), '0'), '.');
@endphp
<article class="flex flex-col overflow-hidden rounded-lg border border-linea-suave bg-panel">
    <div class="portada relative">
        <x-imagen :modelo="$promo" :alt="$promo->titulo" :ancho="600" class="h-full w-full object-cover" />
        <span class="absolute top-3 left-3 rounded bg-metal px-2.5 py-1 font-display text-lg leading-none tracking-wide">-{{ $descuento }}%</span>
    </div>
    <div class="flex flex-1 flex-col p-6">
        <h3 class="font-display text-2xl tracking-wide text-tiza uppercase">{{ $promo->titulo }}</h3>
        @if (! empty($promo->plan))
            <p class="mt-1 text-xs font-semibold text-cemento">Plan {{ $promo->plan }}</p>
        @endif
        @if (! empty($promo->descripcion))
            <p class="mt-3 text-sm text-tiza-2">{{ $promo->descripcion }}</p>
        @endif
        @if (! empty($promo->condiciones))
            <p class="mt-3 border-l-2 border-linea pl-3 text-xs text-cemento">Condiciones: {{ $promo->condiciones }}</p>
        @endif
        <p class="mt-auto pt-5 text-xs text-cemento">
            Del {{ \Illuminate\Support\Carbon::parse($promo->fecha_inicio)->format('d/m/Y') }}
            al {{ \Illuminate\Support\Carbon::parse($promo->fecha_fin)->format('d/m/Y') }}
        </p>
    </div>
</article>
