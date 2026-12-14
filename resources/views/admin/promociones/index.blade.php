@extends('layouts.app')

@section('titulo', 'Promociones — StarFit')
@section('encabezado', 'Promociones y campañas')

@section('contenido')
    <div class="space-y-5">
        <div class="flex justify-end">
            <a href="{{ route('admin.promociones.create') }}" class="btn-primario px-4 py-2.5 text-xs">
                + Nueva promoción
            </a>
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Promoción</th>
                            <th class="px-5 py-3">Plan</th>
                            <th class="px-5 py-3">Descuento</th>
                            <th class="px-5 py-3">Vigencia</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($promociones as $promo)
                            <tr>
                                <td class="px-5 py-3.5 font-semibold text-tiza">{{ $promo->titulo }}</td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ $promo->plan?->nombre ?? 'Todos los planes' }}</td>
                                <td class="px-5 py-3.5 font-bold text-cromo">
                                    {{ $promo->descuento_pct ? rtrim(rtrim(number_format((float) $promo->descuento_pct, 2), '0'), '.') . '%' : 'Especial' }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">
                                    {{ \Illuminate\Support\Carbon::parse($promo->fecha_inicio)->format('d/m/Y') }} → {{ \Illuminate\Support\Carbon::parse($promo->fecha_fin)->format('d/m/Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $promo->activa ? 'bg-exito/15 text-cromo' : 'bg-panel-2 text-tiza-2' }}">
                                        {{ $promo->activa ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.promociones.edit', $promo) }}" class="enlace-sm">Editar</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="tabla-vacia">No hay promociones registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $promociones->links() }}</div>
        </div>
    </div>
@endsection
