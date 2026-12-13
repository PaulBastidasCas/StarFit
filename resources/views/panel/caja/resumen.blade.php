@extends('layouts.app')

@section('titulo', "Resumen turno #{$turno->id} — StarFit")
@section('encabezado', "Arqueo de turno #{$turno->id}")

@section('contenido')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="tarjeta">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-linea-suave pb-4">
                <div>
                    <p class="text-xs text-cemento">Abierto por: <strong class="text-tiza">{{ $turno->abiertoPor?->nombre }}</strong></p>
                    <p class="text-xs text-cemento">Fecha apertura: {{ \Illuminate\Support\Carbon::parse($turno->abierto_en)->format('d/m/Y H:i') }}</p>
                </div>
                <span class="rounded-full bg-panel-2 px-3 py-1 text-xs font-bold text-tiza capitalize">{{ $turno->estado }}</span>
            </div>

            <dl class="mt-5 divide-y divide-linea-suave text-sm">
                <div class="flex justify-between py-2.5">
                    <dt class="text-tiza-2">Fondo inicial</dt>
                    <dd class="font-semibold text-tiza">${{ number_format((float) $resumen->fondo_inicial, 2) }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-tiza-2">Membresías (Efectivo / Transferencia)</dt>
                    <dd class="font-semibold text-tiza">
                        ${{ number_format((float) $resumen->membresias_efectivo, 2) }} / ${{ number_format((float) $resumen->membresias_transferencia, 2) }}
                    </dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-tiza-2">Productos (Efectivo / Transferencia)</dt>
                    <dd class="font-semibold text-tiza">
                        ${{ number_format((float) $resumen->productos_efectivo, 2) }} / ${{ number_format((float) $resumen->productos_transferencia, 2) }}
                    </dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-tiza-2">Trámites (Efectivo / Transferencia)</dt>
                    <dd class="font-semibold text-tiza">
                        ${{ number_format((float) $resumen->tramites_efectivo, 2) }} / ${{ number_format((float) $resumen->tramites_transferencia, 2) }}
                    </dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="font-bold text-tiza">Efectivo esperado en caja</dt>
                    <dd class="font-extrabold text-cromo">${{ number_format((float) $resumen->efectivo_esperado, 2) }}</dd>
                </div>
                @if ($turno->efectivo_contado !== null)
                    <div class="flex justify-between py-2.5">
                        <dt class="font-bold text-tiza">Efectivo contado al cierre</dt>
                        <dd class="font-extrabold text-tiza">${{ number_format((float) $turno->efectivo_contado, 2) }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <a href="{{ route('panel.caja.index') }}" class="inline-block rounded-md border border-linea bg-panel px-4 py-2 text-xs font-semibold text-tiza-2">
            ← Volver a turnos de caja
        </a>
    </div>
@endsection
