{{-- Servicios del gimnasio (los mismos del afiche de StarFit). --}}
@php
    $servicios = [
        ['pesa', 'Área de musculación', 'Máquinas, peso libre y rutina hecha por tu entrenador.'],
        ['grupo', 'Clases grupales', 'Entrena acompañado y a tu ritmo.'],
        ['musica', 'Bailoterapia', 'Cardio con música, sin rutina que memorizar.'],
        ['piscina', 'Piscina', 'Nado libre para recuperar y cuidar las articulaciones.'],
        ['vapor', 'Turco', 'Baño de vapor después del entrenamiento.'],
        ['hidromasaje', 'Hidromasaje', 'Agua caliente para relajar el músculo.'],
        ['locker', 'Lockers', 'Guarda tus cosas mientras entrenas.'],
    ];
@endphp

<ul class="grid gap-px overflow-hidden rounded-lg border border-linea-suave bg-linea-suave sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($servicios as [$icono, $nombre, $detalle])
        <li class="flex gap-4 bg-panel p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-linea text-cromo">
                <x-icono :nombre="$icono" class="h-5 w-5" />
            </span>
            <div>
                <h3 class="text-sm font-bold text-tiza">{{ $nombre }}</h3>
                <p class="mt-1 text-xs text-cemento">{{ $detalle }}</p>
            </div>
        </li>
    @endforeach
    <li class="flex flex-col justify-center bg-panel-2 p-5">
        <p class="font-display text-xl tracking-wide text-tiza uppercase">Zonas húmedas gratis</p>
        <p class="mt-1 text-xs text-tiza-2">Todos los @include('publico.partials.dia-zonas-humedas') para nuestros clientes.</p>
    </li>
</ul>
