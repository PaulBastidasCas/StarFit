@extends('layouts.app')

@section('titulo', "Editar {$producto->nombre} — StarFit")
@section('encabezado', "Producto: {$producto->nombre}")

@section('contenido')
    <div class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Datos principales --}}
            <form action="{{ route('panel.productos.update', $producto) }}" method="POST" class="space-y-4 rounded-lg border border-linea bg-panel p-6 lg:col-span-2">
                @csrf
                @method('PUT')
                <h2 class="titulo-seccion">Datos del producto</h2>

                <div>
                    <label for="nombre" class="etiqueta">Nombre *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" required value="{{ old('nombre', $producto->nombre) }}"
                           class="campo">
                    @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="precio" class="etiqueta">Precio (USD) *</label>
                        <input id="precio" name="precio" type="number" step="0.01" min="0.01" required value="{{ old('precio', $producto->precio) }}"
                               class="campo">
                    </div>

                    <div>
                        <label for="stock_minimo" class="etiqueta">Stock mínimo *</label>
                        <input id="stock_minimo" name="stock_minimo" type="number" min="0" required value="{{ old('stock_minimo', $producto->stock_minimo) }}"
                               class="campo">
                    </div>
                </div>

                <label class="casilla-etiqueta">
                    <input type="checkbox" name="activo" value="1" @checked(old('activo', $producto->activo)) class="casilla">
                    Producto activo
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('panel.productos.index') }}" class="rounded-md border border-linea px-4 py-2 text-xs font-semibold text-tiza-2">Volver</a>
                    <button type="submit" class="btn-oscuro-sm">
                        Guardar cambios
                    </button>
                </div>
            </form>

            {{-- Imagen en Cloudinary --}}
            <x-gestion-imagen :modelo="$producto" titulo="Fotografía"
                :ruta-actualizar="route('panel.productos.foto.actualizar', $producto)"
                :ruta-quitar="route('panel.productos.foto.quitar', $producto)" />
        </div>

        {{-- Ajuste manual de stock + Kardex --}}
        <div class="tarjeta">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="titulo-seccion">Ajuste de stock (Actual: {{ $producto->stock }} unidades)</h2>
            </div>

            <form action="{{ route('panel.productos.ajustar-stock', $producto) }}" method="POST" class="mt-4 grid gap-3 sm:grid-cols-4">
                @csrf
                <div>
                    <label for="ajuste-cantidad" class="sr-only">Cantidad a sumar o restar</label>
                    <input id="ajuste-cantidad" type="number" name="cantidad" required placeholder="Ej. +10 o -2" class="campo-filtro">
                    @error('cantidad') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="ajuste-motivo" class="sr-only">Motivo del ajuste</label>
                    <input id="ajuste-motivo" type="text" name="motivo" minlength="5" maxlength="255" required placeholder="Motivo del ajuste (mín. 5 caracteres)" class="campo-filtro">
                    @error('motivo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-oscuro-sm">
                    Aplicar ajuste
                </button>
            </form>

            <h3 class="mt-6 text-sm font-bold text-tiza">Kardex de movimientos</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full divide-y divide-linea text-xs">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-4 py-2.5">Fecha</th>
                            <th class="px-4 py-2.5">Tipo / Motivo</th>
                            <th class="px-4 py-2.5">Variación</th>
                            <th class="px-4 py-2.5">Saldo</th>
                            <th class="px-4 py-2.5">Usuario</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($movimientos as $mov)
                            <tr>
                                <td class="px-4 py-2.5 text-tiza-2">{{ \Illuminate\Support\Carbon::parse($mov->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 font-medium text-tiza">{{ $mov->motivo ?? $mov->tipo ?? 'Movimiento' }}</td>
                                <td class="px-4 py-2.5 font-bold {{ ($mov->cantidad ?? 0) >= 0 ? 'text-cromo' : 'text-peligro' }}">
                                    {{ ($mov->cantidad ?? 0) > 0 ? '+' . $mov->cantidad : $mov->cantidad }}
                                </td>
                                <td class="px-4 py-2.5 text-tiza-2">{{ $mov->stock_anterior ?? '—' }} → <strong>{{ $mov->stock_resultante ?? '—' }}</strong></td>
                                <td class="px-4 py-2.5 text-tiza-2">{{ $mov->usuario?->nombre ?? 'Sistema' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-cemento">Sin movimientos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
