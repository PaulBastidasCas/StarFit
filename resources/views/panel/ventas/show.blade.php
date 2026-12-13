@extends('layouts.app')

@section('titulo', "Comprobante #{$venta->id} — StarFit")
@section('encabezado', "Comprobante interno de venta #{$venta->id}")

@section('contenido')
    <div class="tarjeta-formulario">
        <div class="flex items-start justify-between border-b border-linea-suave pb-4">
            <div>
                <x-logo alto="h-12" />
                <p class="text-xs text-cemento">Comprobante interno de venta · No constituye factura</p>
            </div>
            <div class="text-right text-xs text-tiza-2">
                <p class="font-bold text-tiza">#{{ $venta->id }}</p>
                <p>{{ \Illuminate\Support\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-2 text-xs text-tiza-2 sm:grid-cols-2">
            <p>Cliente: <strong class="text-tiza">{{ $venta->cliente ? "{$venta->cliente->nombres} {$venta->cliente->apellidos}" : 'Consumidor final' }}</strong></p>
            <p>Método de pago: <strong class="capitalize text-tiza">{{ $venta->metodo_pago }}</strong></p>
            <p>Atendido por: <strong class="text-tiza">{{ $venta->usuario?->nombre }}</strong></p>
            @if ($venta->referencia)
                <p>Referencia: <strong class="text-tiza">{{ $venta->referencia }}</strong></p>
            @endif
        </div>

        <table class="mt-6 min-w-full divide-y divide-linea text-sm">
            <thead class="tabla-cabecera">
                <tr>
                    <th class="px-3 py-2">Producto</th>
                    <th class="px-3 py-2 text-right">Cant.</th>
                    <th class="px-3 py-2 text-right">P. Unit.</th>
                    <th class="px-3 py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-linea-suave">
                @foreach ($venta->detalles as $det)
                    <tr>
                        <td class="px-3 py-2.5 text-tiza">{{ $det->producto?->nombre }}</td>
                        <td class="px-3 py-2.5 text-right text-tiza-2">{{ $det->cantidad }}</td>
                        <td class="px-3 py-2.5 text-right text-tiza-2">${{ number_format((float) $det->precio_unitario, 2) }}</td>
                        <td class="px-3 py-2.5 text-right font-semibold text-tiza">${{ number_format((float) $det->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-linea">
                    <td colspan="3" class="px-3 py-3 text-right font-bold text-tiza">TOTAL</td>
                    <td class="px-3 py-3 text-right text-lg font-extrabold text-cromo">${{ number_format((float) $venta->total, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-6 flex justify-between">
            <a href="{{ route('panel.ventas.index') }}" class="rounded-md border border-linea px-4 py-2 text-xs font-semibold text-tiza-2">← Volver al listado</a>
            <a href="{{ route('panel.ventas.create') }}" class="btn-primario px-4 py-2 text-xs">+ Nueva venta</a>
        </div>
    </div>
@endsection
