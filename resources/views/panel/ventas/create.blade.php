@extends('layouts.app')

@section('titulo', 'Nueva venta — StarFit')
@section('encabezado', 'Registrar venta de productos')

@section('contenido')
    <div class="mx-auto max-w-3xl rounded-lg border border-linea bg-panel p-6 sm:p-8">
        <form action="{{ route('panel.ventas.store') }}" method="POST" class="space-y-6" data-venta>
            @csrf

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="cliente_id" class="etiqueta">ID Cliente (opcional)</label>
                    <input id="cliente_id" name="cliente_id" type="number" min="1" value="{{ old('cliente_id') }}"
                           placeholder="Vacío = consumidor final"
                           class="campo">
                    @error('cliente_id') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="metodo_pago" class="etiqueta">Método de pago *</label>
                    <select id="metodo_pago" name="metodo_pago" required class="campo">
                        <option value="efectivo" @selected(old('metodo_pago') === 'efectivo')>Efectivo</option>
                        <option value="transferencia" @selected(old('metodo_pago') === 'transferencia')>Transferencia</option>
                    </select>
                </div>

                <div>
                    <label for="referencia" class="etiqueta">Referencia (solo transferencia)</label>
                    <input id="referencia" name="referencia" type="text" maxlength="60" value="{{ old('referencia') }}"
                           class="campo">
                    @error('referencia') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-tiza">Detalle de productos *</h2>
                    <button type="button" data-agregar-fila="#lineas-venta" class="btn-oscuro-sm px-3 py-1.5">
                        + Agregar producto
                    </button>
                </div>
                @error('items') <p class="error-campo">{{ $message }}</p> @enderror

                @php $itemsOld = old('items') ?: [['producto_id' => '', 'cantidad' => 1]]; @endphp
                <div id="lineas-venta" class="mt-3 space-y-2.5"
                     data-filas data-plantilla="#tpl-linea-venta" data-siguiente="{{ max(array_keys($itemsOld)) + 1 }}" data-minimo="1">
                    @foreach ($itemsOld as $i => $item)
                        @include('panel.ventas.partials.linea-venta', ['i' => $i, 'item' => $item])
                    @endforeach
                </div>

                <p class="mt-3 text-right text-sm text-tiza-2">
                    Total estimado: <strong class="text-base text-tiza" data-venta-total>$0.00</strong>
                    <span class="block text-[11px] text-cemento">La base confirma precios y stock al registrar.</span>
                </p>
            </div>

            <div class="acciones-formulario">
                <a href="{{ route('panel.ventas.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Registrar venta
                </button>
            </div>
        </form>
    </div>

    <template id="tpl-linea-venta">
        @include('panel.ventas.partials.linea-venta', ['i' => '__I__', 'item' => []])
    </template>
@endsection
