@extends('layouts.app')

@section('titulo', 'Ventas — StarFit')
@section('encabezado', 'Historial de ventas')

@section('contenido')
    <div class="space-y-5">
        <div class="flex flex-col justify-between gap-3 rounded-lg border border-linea bg-panel p-5 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('panel.ventas.index') }}" class="flex gap-2">
                <input type="date" name="fecha" value="{{ $fecha }}" class="rounded-md border border-linea px-3.5 py-2 text-sm">
                <button type="submit" class="btn-oscuro-sm">Filtrar fecha</button>
            </form>

            <a href="{{ route('panel.ventas.create') }}" class="btn-primario px-4 py-2.5 text-center text-xs">
                + Nueva venta
            </a>
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">#</th>
                            <th class="px-5 py-3">Fecha</th>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Método</th>
                            <th class="px-5 py-3">Cajero</th>
                            <th class="px-5 py-3 text-right">Total</th>
                            <th class="px-5 py-3 text-right">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($ventas as $v)
                            <tr>
                                <td class="px-5 py-3.5 font-mono text-xs text-cemento">#{{ $v->id }}</td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ \Illuminate\Support\Carbon::parse($v->fecha)->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3.5 text-tiza">
                                    {{ $v->cliente ? "{$v->cliente->nombres} {$v->cliente->apellidos}" : 'Consumidor final' }}
                                </td>
                                <td class="px-5 py-3.5 capitalize text-tiza-2">{{ $v->metodo_pago }}</td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $v->usuario?->nombre }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-cromo">${{ number_format((float) $v->total, 2) }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('panel.ventas.show', $v) }}" class="font-semibold text-tiza hover:underline">Ver →</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="tabla-vacia">No hay ventas registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $ventas->links() }}</div>
        </div>
    </div>
@endsection
