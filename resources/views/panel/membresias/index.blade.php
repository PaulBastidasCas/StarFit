@extends('layouts.app')

@section('titulo', 'Membresías — StarFit')
@section('encabezado', 'Gestión de membresías')

@section('contenido')
    <div class="space-y-5">
        <div class="flex flex-col justify-between gap-3 rounded-lg border border-linea bg-panel p-5 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('panel.membresias.index') }}" class="flex flex-1 flex-wrap gap-2">
                <input type="search" name="q" value="{{ $busqueda }}" aria-label="Buscar cliente por nombre o teléfono" placeholder="Buscar cliente por nombre o teléfono..."
                       class="min-w-60 flex-1 rounded-md border border-linea px-3.5 py-2 text-sm">
                <select name="estado" aria-label="Filtrar" class="rounded-md border border-linea px-3 py-2 text-sm" data-enviar-al-cambiar>
                    <option value="">Todos los estados</option>
                    <option value="activa" @selected($estado === 'activa')>Activa</option>
                    <option value="vencida" @selected($estado === 'vencida')>Vencida</option>
                    <option value="cancelada" @selected($estado === 'cancelada')>Cancelada</option>
                    <option value="reemplazada" @selected($estado === 'reemplazada')>Reemplazada (mejora de plan)</option>
                </select>
                <button type="submit" class="btn-oscuro-sm">Filtrar</button>
            </form>

            <a href="{{ route('panel.membresias.create') }}" class="btn-primario px-4 py-2.5 text-center text-xs">
                + Asignar membresía
            </a>
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Plan</th>
                            <th class="px-5 py-3">Vigencia</th>
                            <th class="px-5 py-3">Pagado / Saldo</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($membresias as $m)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('panel.clientes.show', $m->cliente_id) }}" class="font-semibold text-tiza hover:text-cromo">
                                        {{ $m->cliente?->nombres }} {{ $m->cliente?->apellidos }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ $m->plan?->nombre }}</td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">
                                    {{ \Illuminate\Support\Carbon::parse($m->fecha_inicio)->format('d/m/Y') }} → {{ \Illuminate\Support\Carbon::parse($m->fecha_fin)->format('d/m/Y') }}
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <span class="font-bold text-cromo">${{ number_format((float) $m->monto_pagado, 2) }}</span>
                                    @if ($m->saldo_pendiente > 0)
                                        <span class="block text-peligro">Pendiente: ${{ number_format((float) $m->saldo_pendiente, 2) }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $m->estado === 'activa' ? 'bg-exito/15 text-cromo' : 'bg-panel-2 text-tiza-2' }}">
                                        {{ $m->estado }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right text-xs">
                                    @if ($m->estado === 'activa')
                                        <a href="{{ route('panel.membresias.form-mejorar', $m) }}" class="enlace">Mejorar</a>
                                    @else
                                        <a href="{{ route('panel.clientes.show', $m->cliente_id) }}" class="text-tiza-2 hover:underline">Ver</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="tabla-vacia">No hay membresías registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $membresias->links() }}</div>
        </div>
    </div>
@endsection
