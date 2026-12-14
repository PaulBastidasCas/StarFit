@extends('layouts.app')

@section('titulo', 'Mi rutina — StarFit')
@section('encabezado', 'Mi rutina de entrenamiento')

@section('contenido')
    @php
        $nombresDias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];
    @endphp

    @if (! $rutina)
        <div class="rounded-lg border border-linea bg-panel p-8 text-center">
            <h2 class="titulo-seccion">No tienes una rutina vigente asignada</h2>
            <p class="mt-1 text-sm text-tiza-2">Solicita a tu entrenador en sala que te asigne un plan de ejercicios personalizado.</p>
        </div>
    @else
        <div class="space-y-6">
            {{-- Encabezado de la rutina --}}
            <div class="tarjeta">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <span class="inline-flex rounded-full bg-exito/15 px-2.5 py-0.5 text-xs font-bold text-cromo">Rutina vigente</span>
                        <h2 class="mt-2 text-xl font-extrabold text-tiza">{{ $rutina->nombre }}</h2>
                        @if (! empty($rutina->objetivo))
                            <p class="mt-1 text-sm text-tiza-2">Objetivo: <strong class="text-tiza">{{ $rutina->objetivo }}</strong></p>
                        @endif
                    </div>

                    <div class="rounded-md bg-panel-2 px-4 py-3 text-xs text-tiza-2">
                        <p>Inicio: <strong class="text-tiza">{{ \Illuminate\Support\Carbon::parse($rutina->semana_inicio)->format('d/m/Y') }}</strong></p>
                        <p class="mt-1">Fin: <strong class="text-tiza">{{ \Illuminate\Support\Carbon::parse($rutina->fecha_fin)->format('d/m/Y') }}</strong></p>
                    </div>
                </div>
            </div>

            {{-- Ejercicios agrupados por día --}}
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($ejerciciosPorDia as $dia => $ejercicios)
                    <section class="tarjeta-tabla">
                        <header class="btn-oscuro px-5 py-3 text-sm">
                            {{ $nombresDias[(int) $dia] ?? "Día {$dia}" }}
                        </header>
                        <ul class="divide-y divide-linea-suave">
                            @foreach ($ejercicios as $ej)
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                    <div>
                                        <span class="mr-2 inline-flex h-5 w-5 items-center justify-center rounded-full bg-panel-2 text-xs font-bold text-tiza-2">
                                            {{ $ej->orden }}
                                        </span>
                                        <span class="font-semibold text-tiza">{{ $ej->ejercicio }}</span>
                                    </div>
                                    <span class="shrink-0 rounded-lg bg-exito/15 px-2.5 py-1 text-xs font-bold text-cromo">
                                        {{ $ej->series }} × {{ $ej->repeticiones }} reps
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
@endsection
