@extends('layouts.app')

@section('titulo', 'Mi membresía — StarFit')
@section('encabezado', 'Mi membresía')

@section('contenido')
    @if (! $membresia)
        <div class="rounded-lg border border-linea bg-panel p-8 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-panel-2 text-lg font-bold text-cemento">!</span>
            <h2 class="mt-4 text-lg font-bold text-tiza">Aún no tienes una membresía registrada</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-tiza-2">
                Acércate a recepción para activar tu plan o revisa nuestras tarifas y promociones vigentes.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('publico.servicios') }}" class="btn-primario px-5 py-2.5 text-sm">
                    Ver planes disponibles
                </a>
                <a href="{{ route('publico.promociones') }}" class="rounded-md border border-linea bg-panel px-5 py-2.5 text-sm font-semibold text-tiza-2 transition hover:bg-panel-2">
                    Ver promociones
                </a>
            </div>
        </div>
    @else
        @php
            $semaforo = $membresia->semaforo ?? 'sin_membresia';
            $estilosSemaforo = match ($semaforo) {
                'verde' => ['badge' => 'bg-exito/15 text-cromo border-exito/30', 'texto' => 'Activa y vigente', 'punto' => 'bg-exito-fuerte'],
                'amarillo' => ['badge' => 'bg-aviso/15 text-aviso border-aviso/30', 'texto' => 'Próxima a vencer', 'punto' => 'bg-aviso-fuerte'],
                'rojo' => ['badge' => 'bg-peligro/15 text-peligro border-peligro/30', 'texto' => 'Vencida', 'punto' => 'bg-peligro-fuerte'],
                'gris' => ['badge' => 'bg-panel-3 text-tiza-2 border-linea', 'texto' => 'Suspendida / Inactiva', 'punto' => 'bg-cemento'],
                default => ['badge' => 'bg-panel-2 text-tiza-2 border-linea', 'texto' => 'Sin membresía activa', 'punto' => 'bg-cemento'],
            };
        @endphp

        <div class="space-y-6">
            {{-- Tarjeta principal de estado --}}
            <div class="rounded-lg border border-linea bg-panel p-6 sm:p-8">
                <div class="flex flex-col justify-between gap-4 border-b border-linea-suave pb-6 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xs font-semibold text-cemento">Socio registrado</p>
                        <h2 class="mt-1 text-2xl font-extrabold text-tiza">{{ $membresia->nombre_completo }}</h2>
                        <p class="mt-1 text-sm text-tiza-2">
                            Plan actual: <strong class="text-tiza">{{ $membresia->plan ?? 'Sin plan asignado' }}</strong>
                        </p>
                    </div>

                    <span class="inline-flex items-center gap-2 self-start rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $estilosSemaforo['badge'] }}">
                        <span class="h-2.5 w-2.5 rounded-full {{ $estilosSemaforo['punto'] }}"></span>
                        {{ $estilosSemaforo['texto'] }}
                    </span>
                </div>

                @if ($membresia->plan)
                    <div class="mt-6 grid gap-4 sm:grid-cols-3">
                        <div class="rounded-md bg-panel-2 p-4">
                            <p class="text-xs font-medium text-cemento">Fecha de inicio</p>
                            <p class="mt-1 text-base font-bold text-tiza">
                                {{ $membresia->fecha_inicio ? \Illuminate\Support\Carbon::parse($membresia->fecha_inicio)->format('d/m/Y') : '—' }}
                            </p>
                        </div>

                        <div class="rounded-md bg-panel-2 p-4">
                            <p class="text-xs font-medium text-cemento">Fecha de vencimiento</p>
                            <p class="mt-1 text-base font-bold text-tiza">
                                {{ $membresia->fecha_fin ? \Illuminate\Support\Carbon::parse($membresia->fecha_fin)->format('d/m/Y') : '—' }}
                            </p>
                        </div>

                        <div class="rounded-md bg-panel-2 p-4">
                            <p class="text-xs font-medium text-cemento">Días restantes</p>
                            <p class="mt-1 text-base font-extrabold {{ ($membresia->dias_restantes ?? 0) > 7 ? 'text-cromo' : (($membresia->dias_restantes ?? 0) >= 0 ? 'text-aviso' : 'text-peligro') }}">
                                {{ $membresia->dias_restantes !== null ? max(0, (int) $membresia->dias_restantes) . ' días' : '—' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="mt-6 rounded-md border border-aviso/30 bg-aviso/15 p-4 text-sm text-aviso">
                        Tu ficha de cliente ya está activa, pero aún no tienes un plan contratado. Consulta nuestros
                        <a href="{{ route('publico.servicios') }}" class="font-bold underline">planes y servicios</a> o acércate a recepción.
                    </div>
                @endif
            </div>

            {{-- Beneficios del plan --}}
            @if (! empty($membresia->beneficios))
                <div class="tarjeta">
                    <h3 class="titulo-seccion">Beneficios incluidos en tu plan</h3>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($membresia->beneficios as $beneficio)
                            @php
                                $bNombre = is_array($beneficio) ? ($beneficio['beneficio'] ?? $beneficio['nombre'] ?? '') : ($beneficio->beneficio ?? $beneficio->nombre ?? '');
                                $bDetalle = is_array($beneficio) ? ($beneficio['detalle'] ?? null) : ($beneficio->detalle ?? null);
                                $esZH = is_array($beneficio) ? ($beneficio['es_zona_humeda'] ?? false) : ($beneficio->es_zona_humeda ?? false);
                            @endphp
                            <li class="flex items-start gap-3 rounded-md border border-linea-suave bg-panel-2 p-3.5">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-exito-fuerte text-xs font-bold text-tiza">✓</span>
                                <div class="text-sm">
                                    <p class="font-semibold text-tiza">
                                        {{ $bNombre }}
                                        @if ($esZH)
                                            <span class="ml-1.5 rounded bg-agua/15 px-1.5 py-0.5 text-[10px] font-semibold text-agua">Zona húmeda</span>
                                        @endif
                                    </p>
                                    @if ($bDetalle)
                                        <p class="mt-0.5 text-xs text-tiza-2">{{ $bDetalle }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
@endsection
