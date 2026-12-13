@extends('layouts.app')

@section('titulo', "{$rutina->nombre} — StarFit")
@section('encabezado', 'Detalle de rutina')

@section('contenido')
    @php $dias = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo']; @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg border border-linea bg-panel p-6">
            <div>
                <h2 class="text-xl font-extrabold text-tiza">{{ $rutina->nombre }}</h2>
                <p class="mt-1 text-sm text-tiza-2">
                    Cliente: <strong>{{ $rutina->cliente?->nombres }} {{ $rutina->cliente?->apellidos }}</strong>
                    · Entrenador: <strong>{{ $rutina->entrenador?->nombre }}</strong>
                </p>
                <p class="mt-1 text-xs text-cemento">
                    Inicio: {{ \Illuminate\Support\Carbon::parse($rutina->semana_inicio)->format('d/m/Y') }}
                    · Duración: {{ $rutina->duracion_semanas }} semanas
                    @if ($rutina->objetivo) · Objetivo: {{ $rutina->objetivo }} @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('panel.rutinas.pdf', $rutina) }}" target="_blank" class="rounded-md bg-agua-fuerte px-3.5 py-2 text-xs font-bold text-tiza hover:bg-agua-fuerte">
                    Exportar PDF
                </a>
                <a href="{{ route('panel.rutinas.edit', $rutina) }}" class="rounded-md border border-linea bg-panel px-3.5 py-2 text-xs font-semibold text-tiza hover:bg-panel-2">
                    Editar
                </a>
                <form action="{{ route('panel.rutinas.destroy', $rutina) }}" method="POST" data-confirmar="¿Eliminar esta rutina? Esta acción no se puede deshacer.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cursor-pointer rounded-md border border-peligro/30 px-3.5 py-2 text-xs font-semibold text-peligro hover:bg-peligro/15">
                        Eliminar
                    </button>
                </form>
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($detallesPorDia as $dia => $items)
                <section class="tarjeta-tabla">
                    <header class="btn-oscuro px-5 py-3 text-sm">{{ $dias[(int) $dia] ?? "Día {$dia}" }}</header>
                    <ul class="divide-y divide-linea-suave">
                        @foreach ($items as $ej)
                            <li class="flex items-center justify-between px-5 py-3 text-sm">
                                <span class="font-medium text-tiza">{{ $ej->orden }}. {{ $ej->ejercicio }}</span>
                                <span class="rounded-lg bg-exito/15 px-2.5 py-1 text-xs font-bold text-cromo">{{ $ej->series }} × {{ $ej->repeticiones }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
@endsection
