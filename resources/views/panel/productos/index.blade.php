@extends('layouts.app')

@section('titulo', 'Productos e inventario — StarFit')
@section('encabezado', 'Inventario de productos')

@section('contenido')
    <div class="space-y-5">
        <div class="flex flex-col justify-between gap-3 rounded-lg border border-linea bg-panel p-5 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('panel.productos.index') }}" class="flex flex-1 flex-wrap gap-2">
                <input type="search" name="q" value="{{ $busqueda }}" aria-label="Buscar producto" placeholder="Buscar producto..."
                       class="min-w-60 flex-1 rounded-md border border-linea px-3.5 py-2 text-sm">
                <select name="filtro" aria-label="Filtrar" class="rounded-md border border-linea px-3 py-2 text-sm" data-enviar-al-cambiar>
                    <option value="">Todos</option>
                    <option value="bajo_stock" @selected($filtro === 'bajo_stock')>Bajo stock (reposición)</option>
                    <option value="activos" @selected($filtro === 'activos')>Solo activos</option>
                </select>
                <button type="submit" class="btn-oscuro-sm">Filtrar</button>
            </form>

            <a href="{{ route('panel.productos.create') }}" class="btn-primario px-4 py-2.5 text-center text-xs">
                + Nuevo producto
            </a>
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Producto</th>
                            <th class="px-5 py-3">Precio</th>
                            <th class="px-5 py-3">Stock</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Gestionar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($productos as $p)
                            <tr>
                                <td class="flex items-center gap-3 px-5 py-3.5">
                                    <x-imagen :modelo="$p" :alt="$p->nombre" :ancho="100" class="h-10 w-10 rounded-lg object-cover bg-panel-2" />
                                    <span class="font-semibold text-tiza">{{ $p->nombre }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-tiza">${{ number_format((float) $p->precio, 2) }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="font-bold {{ $p->stock <= $p->stock_minimo ? 'text-peligro' : 'text-tiza' }}">{{ $p->stock }}</span>
                                    <span class="text-xs text-cemento">(mín. {{ $p->stock_minimo }})</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $p->activo ? 'bg-exito/15 text-cromo' : 'bg-panel-2 text-tiza-2' }}">
                                        {{ $p->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('panel.productos.edit', $p) }}" class="enlace">Editar / Kardex</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="tabla-vacia">No hay productos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $productos->links() }}</div>
        </div>
    </div>
@endsection
