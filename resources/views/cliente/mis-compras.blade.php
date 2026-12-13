@extends('layouts.app')

@section('titulo', 'Mis compras — StarFit')
@section('encabezado', 'Mis compras')

@section('contenido')
    @if ($compras->isEmpty())
        <div class="rounded-lg border border-linea bg-panel p-8 text-center">
            <h2 class="titulo-seccion">Aún no registras compras en tienda</h2>
            <p class="mt-1 text-sm text-tiza-2">Tus compras de suplementos, bebidas o accesorios en el gimnasio aparecerán aquí.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($compras as $compra)
                <article class="tarjeta-tabla">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-linea-suave bg-panel-2 px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="btn-oscuro px-2.5 py-1 text-xs">
                                Comprobante #{{ $compra->venta_id }}
                            </span>
                            <span class="text-xs text-tiza-2">
                                {{ \Illuminate\Support\Carbon::parse($compra->fecha)->format('d/m/Y H:i') }}
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="rounded-md bg-panel px-2.5 py-1 text-xs font-semibold text-tiza-2 ring-1 ring-linea capitalize">
                                {{ $compra->metodo_pago }}
                            </span>
                            <span class="text-base font-extrabold text-tiza">
                                ${{ number_format((float) $compra->total, 2) }}
                            </span>
                        </div>
                    </div>

                    @if (! empty($compra->productos))
                        <div class="divide-y divide-linea-suave px-5">
                            @foreach ($compra->productos as $item)
                                <div class="flex items-center justify-between py-3 text-sm">
                                    <div>
                                        <p class="font-medium text-tiza">{{ $item['producto'] ?? 'Producto' }}</p>
                                        <p class="text-xs text-cemento">
                                            {{ $item['cantidad'] ?? 1 }} × ${{ number_format((float) ($item['precio_unitario'] ?? 0), 2) }}
                                        </p>
                                    </div>
                                    <span class="font-semibold text-tiza">
                                        ${{ number_format((float) ($item['subtotal'] ?? 0), 2) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
@endsection
