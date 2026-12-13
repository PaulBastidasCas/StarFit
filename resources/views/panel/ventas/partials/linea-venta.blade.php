{{--
    Una línea de la venta. $i es el índice o '__I__' en la plantilla de
    resources/js/modulos/filas-dinamicas.js. Cada opción lleva data-precio y
    data-stock para el total en vivo (resources/js/modulos/venta.js).
--}}
@php $item = $item ?? []; @endphp

<div class="grid gap-2 sm:grid-cols-12" data-fila>
    <div class="sm:col-span-8">
        <label for="item-{{ $i }}-producto" class="sr-only">Producto</label>
        <select id="item-{{ $i }}-producto" name="items[{{ $i }}][producto_id]" required class="campo-compacto">
            <option value="">Selecciona un producto...</option>
            @foreach ($productos as $prod)
                <option value="{{ $prod->id }}" data-precio="{{ $prod->precio }}" data-stock="{{ $prod->stock }}"
                        @selected((int) ($item['producto_id'] ?? 0) === $prod->id)>
                    {{ $prod->nombre }} — ${{ number_format((float) $prod->precio, 2) }} (Stock: {{ $prod->stock }})
                </option>
            @endforeach
        </select>
        @error("items.{$i}.producto_id") <p class="error-campo">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-3">
        <label for="item-{{ $i }}-cantidad" class="sr-only">Cantidad</label>
        <input id="item-{{ $i }}-cantidad" type="number" name="items[{{ $i }}][cantidad]" min="1" max="999" required
               value="{{ $item['cantidad'] ?? 1 }}" class="campo-compacto">
        @error("items.{$i}.cantidad") <p class="error-campo">{{ $message }}</p> @enderror
    </div>
    <div class="flex items-center sm:col-span-1">
        <button type="button" data-quitar-fila class="btn-quitar-fila" aria-label="Quitar producto">✕</button>
    </div>
</div>
