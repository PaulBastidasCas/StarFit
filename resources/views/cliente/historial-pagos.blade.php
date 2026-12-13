@extends('layouts.app')

@section('titulo', 'Historial de pagos — StarFit')
@section('encabezado', 'Historial de pagos')

@section('contenido')
    @if (empty($pagos))
        <div class="rounded-lg border border-linea bg-panel p-8 text-center">
            <h2 class="titulo-seccion">No tienes pagos registrados</h2>
            <p class="mt-1 text-sm text-tiza-2">Aquí aparecerán los pagos y abonos realizados por tus membresías.</p>
        </div>
    @else
        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3.5">Fecha</th>
                            <th class="px-5 py-3.5">Concepto</th>
                            <th class="px-5 py-3.5">Plan</th>
                            <th class="px-5 py-3.5">Método</th>
                            <th class="px-5 py-3.5">Referencia</th>
                            <th class="px-5 py-3.5 text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @foreach ($pagos as $pago)
                            <tr class="hover:bg-panel-2/70">
                                <td class="whitespace-nowrap px-5 py-3.5 text-tiza-2">
                                    {{ isset($pago->fecha_pago) ? \Illuminate\Support\Carbon::parse($pago->fecha_pago)->format('d/m/Y H:i') : '—' }}
                                </td>
                                <td class="px-5 py-3.5 font-medium text-tiza">
                                    {{ $pago->concepto ?? 'Pago de membresía' }}
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">
                                    {{ $pago->plan ?? $pago->plan_nombre ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span class="rounded-md bg-panel-2 px-2 py-0.5 text-xs font-semibold text-tiza-2 capitalize">
                                        {{ $pago->metodo_pago ?? '—' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-cemento">
                                    {{ $pago->referencia ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-bold text-cromo">
                                    ${{ number_format((float) ($pago->monto ?? 0), 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
