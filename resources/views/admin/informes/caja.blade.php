@extends('layouts.app')

@section('titulo', 'Informe diario de caja — StarFit')
@section('encabezado', 'Informe diario de caja')

@section('contenido')
    @php
        $totales = $resumen['totales'];
        $movimientos = $resumen['movimientos'];
    @endphp

    <div class="space-y-6">
        {{-- Selector de fecha --}}
        <form method="GET" action="{{ route('admin.informes.caja') }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-linea bg-panel p-5">
            <label for="fecha" class="text-xs font-semibold text-tiza-2">Fecha de corte:</label>
            <input id="fecha" type="date" name="fecha" value="{{ $fecha }}" class="rounded-md border border-linea px-3.5 py-2 text-sm">
            <button type="submit" class="btn-oscuro px-4 py-2 text-xs">Consultar día</button>
        </form>

        {{-- Totales del día --}}
        @if ($totales)
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="tarjeta-compacta">
                    <p class="text-xs font-semibold text-cemento">Total del día</p>
                    <p class="mt-3 cifra texto-metal">${{ number_format((float) $totales->total_dia, 2) }}</p>
                    <p class="mt-1 text-xs text-cemento">{{ $totales->num_movimientos }} movimientos</p>
                </div>

                <div class="tarjeta-compacta">
                    <p class="text-xs font-semibold text-cemento">Total efectivo</p>
                    <p class="mt-3 cifra text-3xl">${{ number_format((float) $totales->total_efectivo, 2) }}</p>
                    <p class="mt-1 text-xs text-cemento">Memb: ${{ number_format((float) $totales->membresias_efectivo, 2) }} · Prod: ${{ number_format((float) $totales->productos_efectivo, 2) }}</p>
                </div>

                <div class="tarjeta-compacta">
                    <p class="text-xs font-semibold text-cemento">Total transferencias</p>
                    <p class="mt-3 cifra text-3xl text-agua">${{ number_format((float) $totales->total_transferencia, 2) }}</p>
                    <p class="mt-1 text-xs text-cemento">Memb: ${{ number_format((float) $totales->membresias_transferencia, 2) }} · Prod: ${{ number_format((float) $totales->productos_transferencia, 2) }}</p>
                </div>

                <div class="tarjeta-compacta">
                    <p class="text-xs font-semibold text-cemento">Trámites del día</p>
                    <p class="mt-3 cifra text-3xl">
                        ${{ number_format((float) $totales->tramites_efectivo + (float) $totales->tramites_transferencia, 2) }}
                    </p>
                    <p class="mt-1 text-xs text-cemento">Efec: ${{ number_format((float) $totales->tramites_efectivo, 2) }} · Transf: ${{ number_format((float) $totales->tramites_transferencia, 2) }}</p>
                </div>
            </div>
        @endif

        {{-- Detalle de movimientos --}}
        <div class="tarjeta-tabla">
            <div class="border-b border-linea-suave px-5 py-4">
                <h2 class="titulo-seccion">Movimientos detallados ({{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Hora</th>
                            <th class="px-5 py-3">Origen</th>
                            <th class="px-5 py-3">Descripción</th>
                            <th class="px-5 py-3">Método</th>
                            <th class="px-5 py-3">Referencia</th>
                            <th class="px-5 py-3">Registrado por</th>
                            <th class="px-5 py-3 text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($movimientos as $mov)
                            <tr>
                                <td class="px-5 py-3.5 text-tiza-2">{{ \Illuminate\Support\Carbon::parse($mov->fecha_hora)->format('H:i') }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-md bg-panel-2 px-2 py-0.5 text-xs font-semibold text-tiza-2 capitalize">{{ $mov->origen }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-tiza">{{ $mov->descripcion }}</td>
                                <td class="px-5 py-3.5 capitalize text-tiza-2">{{ $mov->metodo_pago }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-cemento">{{ $mov->referencia ?: '—' }}</td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $mov->registrado_por }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-cromo">${{ number_format((float) $mov->monto, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="tabla-vacia">No se registraron movimientos en esta fecha.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
