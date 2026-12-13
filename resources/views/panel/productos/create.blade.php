@extends('layouts.app')

@section('titulo', 'Nuevo producto — StarFit')
@section('encabezado', 'Registrar producto')

@section('contenido')
    <div class="mx-auto max-w-xl rounded-lg border border-linea bg-panel p-6 sm:p-8">
        <form action="{{ route('panel.productos.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="nombre" class="etiqueta">Nombre del producto *</label>
                <input id="nombre" name="nombre" type="text" maxlength="100" required value="{{ old('nombre') }}"
                       class="campo">
                @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="precio" class="etiqueta">Precio (USD) *</label>
                    <input id="precio" name="precio" type="number" step="0.01" min="0.01" required value="{{ old('precio') }}"
                           class="campo">
                    @error('precio') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="stock" class="etiqueta">Stock inicial *</label>
                    <input id="stock" name="stock" type="number" min="0" required value="{{ old('stock', 0) }}"
                           class="campo">
                    @error('stock') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="stock_minimo" class="etiqueta">Stock mínimo *</label>
                    <input id="stock_minimo" name="stock_minimo" type="number" min="0" required value="{{ old('stock_minimo', 5) }}"
                           class="campo">
                    @error('stock_minimo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="activo" value="1" checked class="casilla">
                Producto activo para la venta
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('panel.productos.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar producto
                </button>
            </div>
        </form>
    </div>
@endsection
