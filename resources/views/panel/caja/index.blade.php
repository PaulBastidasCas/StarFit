@extends('layouts.app')

@section('titulo', 'Caja y turnos — StarFit')
@section('encabezado', 'Control de turnos de caja')

@section('contenido')
    <div class="space-y-6">
        {{-- Turno actual --}}
        @if ($turnoAbierto)
            <div class="rounded-lg border border-exito/30 bg-panel p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-linea-suave pb-4">
                    <div>
                        <span class="rounded-full bg-exito/15 px-2.5 py-0.5 text-xs font-bold text-cromo">Turno abierto #{{ $turnoAbierto->id }}</span>
                        <p class="mt-1 text-sm text-tiza-2">
                            Abierto por <strong>{{ $turnoAbierto->abiertoPor?->nombre }}</strong>
                            el {{ \Illuminate\Support\Carbon::parse($turnoAbierto->abierto_en)->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <a href="{{ route('panel.caja.resumen', $turnoAbierto) }}" class="enlace-sm">Ver arqueo detallado →</a>
                </div>

                @if ($resumenTurnoAbierto)
                    <div class="mt-4 grid gap-3 sm:grid-cols-4 text-sm">
                        <div class="rounded-md bg-panel-2 p-3.5">
                            <p class="text-xs text-cemento">Fondo inicial</p>
                            <p class="mt-1 font-bold text-tiza">${{ number_format((float) $resumenTurnoAbierto->fondo_inicial, 2) }}</p>
                        </div>
                        <div class="rounded-md bg-panel-2 p-3.5">
                            <p class="text-xs text-cemento">Efectivo cobrado</p>
                            <p class="mt-1 font-bold text-cromo">${{ number_format((float) $resumenTurnoAbierto->efectivo_cobrado, 2) }}</p>
                        </div>
                        <div class="rounded-md bg-panel-2 p-3.5">
                            <p class="text-xs text-cemento">Transferencias</p>
                            <p class="mt-1 font-bold text-agua">${{ number_format((float) $resumenTurnoAbierto->transferencias, 2) }}</p>
                        </div>
                        <div class="rounded-md bg-exito/15 p-3.5">
                            <p class="text-xs text-cromo">Efectivo esperado</p>
                            <p class="mt-1 font-extrabold text-cromo">${{ number_format((float) $resumenTurnoAbierto->efectivo_esperado, 2) }}</p>
                        </div>
                    </div>
                @endif

                <form action="{{ route('panel.caja.cerrar', $turnoAbierto) }}" method="POST" class="mt-5 grid gap-3 border-t border-linea-suave pt-4 sm:grid-cols-4"
                      data-confirmar="¿Cerrar el turno de caja? Después ya no se podrán registrar cobros en él.">
                    @csrf
                    <div>
                        <label for="efectivo_contado" class="sr-only">Efectivo contado</label>
                        <input id="efectivo_contado" type="number" step="0.01" min="0" max="99999.99" name="efectivo_contado" required placeholder="Efectivo contado ($)"
                               class="campo-filtro">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="observacion_cierre" class="sr-only">Observación de cierre</label>
                        <input id="observacion_cierre" type="text" name="observacion" maxlength="255" placeholder="Observación de cierre (obligatoria si hay diferencia)"
                               class="campo-filtro">
                    </div>
                    <button type="submit" class="btn-oscuro-sm">
                        Cerrar turno
                    </button>
                </form>
            </div>
        @else
            <div class="rounded-lg border border-aviso/30 bg-aviso/15 p-6">
                <h2 class="titulo-seccion">No hay turno de caja abierto</h2>
                <p class="mt-1 text-xs text-tiza-2">Abre un turno con el fondo inicial para poder registrar cobros de membresías, ventas y trámites.</p>
                <form action="{{ route('panel.caja.abrir') }}" method="POST" class="mt-4 flex flex-wrap gap-3">
                    @csrf
                    <label for="fondo_inicial" class="sr-only">Fondo inicial</label>
                    <input id="fondo_inicial" type="number" step="0.01" min="0" max="99999.99" name="fondo_inicial" required value="{{ old('fondo_inicial', '0.00') }}"
                           placeholder="Fondo inicial ($)" class="rounded-md border border-linea bg-panel px-3.5 py-2 text-sm">
                    <button type="submit" class="btn-primario px-5 py-2 text-xs">
                        Abrir turno de caja
                    </button>
                </form>
            </div>
        @endif

        {{-- Historial de turnos --}}
        <div class="tarjeta-tabla">
            <div class="border-b border-linea-suave px-5 py-4">
                <h2 class="titulo-seccion">Historial de turnos</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Turno</th>
                            <th class="px-5 py-3">Apertura</th>
                            <th class="px-5 py-3">Cierre</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($historialTurnos as $t)
                            <tr>
                                <td class="px-5 py-3.5 font-mono text-xs text-tiza-2">#{{ $t->id }}</td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">
                                    {{ \Illuminate\Support\Carbon::parse($t->abierto_en)->format('d/m/Y H:i') }} ({{ $t->abiertoPor?->nombre }})
                                </td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">
                                    {{ $t->cerrado_en ? \Illuminate\Support\Carbon::parse($t->cerrado_en)->format('d/m/Y H:i') : 'En curso' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $t->estado === 'abierto' ? 'bg-exito/15 text-cromo' : 'bg-panel-2 text-tiza-2' }}">
                                        {{ $t->estado }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('panel.caja.resumen', $t) }}" class="enlace-sm">Resumen →</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="tabla-vacia">Sin turnos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $historialTurnos->links() }}</div>
        </div>
    </div>
@endsection
