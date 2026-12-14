@extends('layouts.app')

@section('titulo', 'Revisiones administrativas — StarFit')
@section('encabezado', 'Bandeja de revisiones y autorizaciones')

@section('contenido')
    <div class="space-y-8">
        {{-- 1. Trámites de cambio de fecha pendientes --}}
        <section class="tarjeta">
            <h2 class="titulo-seccion">Solicitudes de cambio de fecha pendientes ({{ $tramitesPendientes->count() }})</h2>
            @if ($tramitesPendientes->isEmpty())
                <p class="mt-2 text-sm text-cemento">No hay solicitudes pendientes de revisión.</p>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($tramitesPendientes as $sol)
                        <div class="rounded-md border border-linea p-4">
                            <p class="font-bold text-tiza">
                                {{ $sol->cliente?->nombres }} {{ $sol->cliente?->apellidos }}
                                <span class="text-xs font-normal text-cemento">· Solicitado por {{ $sol->solicitadaPor?->nombre }}</span>
                            </p>
                            <p class="mt-1 text-xs text-tiza-2">
                                Fecha registrada: <strong>{{ $sol->fecha_anterior?->format('d/m/Y') }}</strong>
                                → solicitada: <strong>{{ $sol->fecha_nueva?->format('d/m/Y') }}</strong>
                                · Tarifa: ${{ number_format((float) $sol->tarifa, 2) }}
                                · Motivo: {{ $sol->motivo }}
                            </p>

                            <form action="{{ route('admin.revisiones.tramite', $sol) }}" method="POST" class="mt-3 flex flex-wrap items-center gap-2">
                                @csrf
                                <label for="aprobar-{{ $sol->id }}" class="sr-only">Decisión</label>
                                <select id="aprobar-{{ $sol->id }}" name="aprobar" class="campo-mini font-semibold">
                                    <option value="1">Aprobar</option>
                                    <option value="0">Rechazar</option>
                                </select>
                                <label class="flex items-center gap-1.5 text-xs text-tiza-2">
                                    <input type="checkbox" name="exonerar" value="1" class="casilla">
                                    Exonerar tarifa
                                </label>
                                <label for="obs-tramite-{{ $sol->id }}" class="sr-only">Observación administrativa</label>
                                <input id="obs-tramite-{{ $sol->id }}" type="text" name="observacion" maxlength="255" placeholder="Observación administrativa"
                                       class="campo-mini min-w-52 flex-1">
                                <button type="submit" class="btn-oscuro px-3.5 py-1.5 text-xs">
                                    Resolver
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- 2. Turnos de caja cerrados sin revisar --}}
        <section class="tarjeta">
            <h2 class="titulo-seccion">Turnos de caja cerrados por revisar ({{ $turnosPendientes->count() }})</h2>
            @if ($turnosPendientes->isEmpty())
                <p class="mt-2 text-sm text-cemento">Todos los turnos cerrados han sido auditados.</p>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($turnosPendientes as $turno)
                        <div class="rounded-md border border-linea p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-tiza">
                                    Turno #{{ $turno->id }} · Cerrado por {{ $turno->cerradoPor?->nombre }}
                                    <span class="text-xs font-normal text-cemento">({{ \Illuminate\Support\Carbon::parse($turno->cerrado_en)->format('d/m/Y H:i') }})</span>
                                </p>
                                <a href="{{ route('panel.caja.resumen', $turno) }}" class="enlace-sm">Ver arqueo →</a>
                            </div>
                            <p class="mt-1 text-xs text-tiza-2">
                                Esperado: <strong>${{ number_format((float) $turno->efectivo_esperado, 2) }}</strong>
                                · Contado: <strong>${{ number_format((float) $turno->efectivo_contado, 2) }}</strong>
                                · Diferencia:
                                <strong @class(['text-peligro' => (float) $turno->diferencia < 0, 'text-aviso' => (float) $turno->diferencia > 0, 'text-cromo' => (float) $turno->diferencia == 0])>
                                    ${{ number_format((float) $turno->diferencia, 2) }}
                                </strong>
                            </p>
                            @if ($turno->observacion_cierre)
                                <p class="mt-1 text-xs text-cemento">Observación del cierre: {{ $turno->observacion_cierre }}</p>
                            @endif

                            <form action="{{ route('admin.revisiones.turno', $turno) }}" method="POST" class="mt-3 flex flex-wrap gap-2">
                                @csrf
                                <label for="obs-turno-{{ $turno->id }}" class="sr-only">Nota de auditoría</label>
                                <input id="obs-turno-{{ $turno->id }}" type="text" name="observacion" maxlength="255" placeholder="Nota de auditoría (opcional)"
                                       class="campo-mini min-w-60 flex-1">
                                <button type="submit" class="btn-primario px-3.5 py-1.5 text-xs">
                                    Marcar revisado
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- 3. Cancelación extraordinaria de membresías activas --}}
        <section class="tarjeta">
            <h2 class="titulo-seccion">Cancelación de membresías activas</h2>
            <p class="mt-1 text-xs text-cemento">Solo un administrador puede cancelar una membresía vigente dejando constancia del motivo.</p>

            <div class="mt-4 divide-y divide-linea-suave">
                @forelse ($membresiasCancelables as $m)
                    <form action="{{ route('admin.revisiones.cancelar-membresia', $m) }}" method="POST"
                          data-confirmar="¿Seguro que deseas cancelar esta membresía? El cliente perderá el acceso."
                          class="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-center">
                        @csrf
                        <div>
                            <p class="text-sm font-semibold text-tiza">
                                {{ $m->cliente?->nombres }} {{ $m->cliente?->apellidos }} — {{ $m->plan?->nombre }}
                            </p>
                            <p class="text-xs text-cemento">Vence: {{ \Illuminate\Support\Carbon::parse($m->fecha_fin)->format('d/m/Y') }}</p>
                        </div>
                        <div class="flex gap-2">
                            <label for="motivo-cancelar-{{ $m->id }}" class="sr-only">Motivo de cancelación</label>
                            <input id="motivo-cancelar-{{ $m->id }}" type="text" name="motivo" minlength="5" maxlength="255" required placeholder="Motivo de cancelación (mín. 5 car.)"
                                   class="campo-mini">
                            <button type="submit" class="cursor-pointer rounded-lg bg-peligro-fuerte px-3 py-1.5 text-xs font-bold text-tiza hover:bg-peligro-fuerte">
                                Cancelar
                            </button>
                        </div>
                    </form>
                @empty
                    <p class="py-4 text-sm text-cemento">No hay membresías activas.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
