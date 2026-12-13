{{-- Tarjeta de un plan público ($plan viene de vw_planes_publicos con sus beneficios). --}}
<article class="flex flex-col overflow-hidden rounded-lg border border-linea-suave bg-panel">
    <div class="portada">
        <x-imagen :modelo="$plan" :alt="$plan->nombre" :ancho="600" class="h-full w-full object-cover" />
    </div>
    <div class="flex flex-1 flex-col p-6">
        <div class="flex items-baseline justify-between gap-3">
            <h3 class="font-display text-2xl tracking-wide text-tiza uppercase">{{ $plan->nombre }}</h3>
            <span class="shrink-0 text-xs font-semibold text-cemento">{{ $plan->duracion_dias }} días</span>
        </div>

        @if (! empty($plan->descripcion))
            <p class="mt-2 text-sm text-tiza-2">{{ $plan->descripcion }}</p>
        @endif

        <p class="mt-5 font-display text-5xl leading-none tracking-wide texto-metal">${{ number_format((float) $plan->precio, 2) }}</p>

        <ul class="mt-6 flex-1 space-y-2 border-t border-linea-suave pt-5 text-sm text-tiza-2">
            @forelse ($plan->beneficios ?? [] as $beneficio)
                @php
                    $bNombre = is_array($beneficio) ? ($beneficio['beneficio'] ?? $beneficio['nombre'] ?? '') : ($beneficio->beneficio ?? $beneficio->nombre ?? '');
                    $bDetalle = is_array($beneficio) ? ($beneficio['detalle'] ?? null) : ($beneficio->detalle ?? null);
                @endphp
                <li class="flex gap-2">
                    <x-icono nombre="check" class="mt-0.5 h-4 w-4 shrink-0 text-cromo" />
                    <span>{{ $bNombre }}@if ($bDetalle) <span class="text-cemento">({{ $bDetalle }})</span>@endif</span>
                </li>
            @empty
                <li class="flex gap-2">
                    <x-icono nombre="check" class="mt-0.5 h-4 w-4 shrink-0 text-cromo" />
                    <span>Área de musculación y portal del cliente</span>
                </li>
            @endforelse
        </ul>

        <a href="{{ route('registro.create') }}" class="btn-oscuro mt-6 w-full py-3 text-sm">Inscribirme con este plan</a>
    </div>
</article>
