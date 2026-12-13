@extends('layouts.app')

@section('titulo', "{$cliente->nombres} {$cliente->apellidos} — StarFit")
@section('encabezado', 'Ficha del cliente')

@section('contenido')
    @php
        $esRecepcion = in_array(auth()->user()->rol?->nombre, ['encargado', 'admin'], true);
        $membresiaVigente = $cliente->membresias->firstWhere('estado', 'activa');
    @endphp

    <div class="space-y-6">
        {{-- Cabecera del cliente --}}
        <div class="tarjeta">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="btn-oscuro px-2.5 py-1 text-xs">ID #{{ $cliente->id }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cliente->activo ? 'bg-exito/15 text-cromo' : 'bg-peligro/15 text-peligro' }}">
                            {{ $cliente->activo ? 'Activo' : 'Inactivo' }}
                        </span>
                    </div>
                    <h2 class="mt-2 text-2xl font-extrabold text-tiza">{{ $cliente->nombres }} {{ $cliente->apellidos }}</h2>
                    <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-tiza-2">
                        <span>Correo: <strong class="text-tiza">{{ $cliente->correo }}</strong></span>
                        <span>Teléfono: <strong class="text-tiza">{{ $cliente->telefono }}</strong></span>
                        <span>
                            Nacimiento: <strong class="text-tiza">{{ \Illuminate\Support\Carbon::parse($cliente->fecha_nacimiento)->format('d/m/Y') }}</strong>
                            @if ($cliente->fecha_nac_verificada_en)
                                <span class="ml-1 rounded bg-exito/15 px-1.5 py-0.5 text-[10px] font-bold text-cromo">Verificada</span>
                            @else
                                <span class="ml-1 rounded bg-aviso/15 px-1.5 py-0.5 text-[10px] font-bold text-aviso">Pendiente verificar</span>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($esRecepcion)
                        <a href="{{ route('panel.clientes.edit', $cliente) }}" class="rounded-md border border-linea bg-panel px-3.5 py-2 text-xs font-semibold text-tiza hover:bg-panel-2">
                            Editar datos
                        </a>
                        <a href="{{ route('panel.membresias.create', ['cliente_id' => $cliente->id]) }}" class="btn-primario px-3.5 py-2 text-xs">
                            + Asignar membresía
                        </a>
                        @if (! $cliente->fecha_nac_verificada_en)
                            <form action="{{ route('panel.clientes.verificar-fecha', $cliente) }}" method="POST">
                                @csrf
                                <button type="submit" class="cursor-pointer rounded-md bg-aviso-fuerte px-3.5 py-2 text-xs font-bold text-tiza hover:bg-aviso/25">
                                    Verificar fecha nac.
                                </button>
                            </form>
                        @endif
                    @endif
                    <a href="{{ route('panel.rutinas.create', ['cliente_id' => $cliente->id]) }}" class="btn-oscuro px-3.5 py-2 text-xs">
                        + Nueva rutina
                    </a>
                </div>
            </div>
        </div>

        {{-- Membresías e historial de pagos --}}
        <div class="tarjeta">
            <h3 class="titulo-seccion">Membresías registradas</h3>

            @if ($cliente->membresias->isEmpty())
                <p class="mt-3 text-sm text-cemento">Este cliente no tiene membresías registradas.</p>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($cliente->membresias as $m)
                        <div class="rounded-md border border-linea p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="font-bold text-tiza">{{ $m->plan?->nombre ?? 'Plan' }}</span>
                                    <span class="ml-2 rounded-full bg-panel-2 px-2.5 py-0.5 text-xs font-semibold text-tiza-2 capitalize">{{ $m->estado }}</span>
                                    <p class="mt-1 text-xs text-tiza-2">
                                        Del {{ \Illuminate\Support\Carbon::parse($m->fecha_inicio)->format('d/m/Y') }}
                                        al {{ \Illuminate\Support\Carbon::parse($m->fecha_fin)->format('d/m/Y') }}
                                        · Pagado: <strong>${{ number_format((float) $m->monto_pagado, 2) }}</strong>
                                        @if ($m->saldo_pendiente > 0)
                                            · <span class="font-bold text-peligro">Saldo pendiente: ${{ number_format((float) $m->saldo_pendiente, 2) }}</span>
                                        @endif
                                    </p>
                                </div>

                                @if ($esRecepcion && $m->estado === 'activa')
                                    <a href="{{ route('panel.membresias.form-mejorar', $m) }}" class="rounded-lg border border-cromo px-3 py-1.5 text-xs font-semibold text-cromo hover:bg-exito/15">
                                        Mejorar plan
                                    </a>
                                @endif
                            </div>

                            @if ($esRecepcion && $m->saldo_pendiente > 0 && $m->estado === 'activa')
                                <form action="{{ route('panel.membresias.pago', $m) }}" method="POST" class="mt-4 grid gap-2 border-t border-linea-suave pt-3 sm:grid-cols-4">
                                    @csrf
                                    <label for="abono-{{ $m->id }}-monto" class="sr-only">Monto del abono</label>
                                    <input id="abono-{{ $m->id }}-monto" type="number" step="0.01" min="0.01" max="{{ $m->saldo_pendiente }}" name="monto" required
                                           placeholder="Abono (máx. ${{ number_format($m->saldo_pendiente, 2) }})" class="campo-mini">
                                    <label for="abono-{{ $m->id }}-metodo" class="sr-only">Método de pago</label>
                                    <select id="abono-{{ $m->id }}-metodo" name="metodo_pago" class="campo-mini">
                                        <option value="efectivo">Efectivo</option>
                                        <option value="transferencia">Transferencia</option>
                                    </select>
                                    <label for="abono-{{ $m->id }}-ref" class="sr-only">Referencia</label>
                                    <input id="abono-{{ $m->id }}-ref" type="text" name="referencia" maxlength="60" placeholder="Referencia (solo transferencia)" class="campo-mini">
                                    <button type="submit" class="btn-primario px-3 py-1.5">
                                        Registrar abono
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Rutina activa y últimas asistencias --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="tarjeta">
                <div class="flex items-center justify-between">
                    <h3 class="titulo-seccion">Rutina vigente</h3>
                    @if ($cliente->rutinaActiva)
                        <a href="{{ route('panel.rutinas.show', $cliente->rutinaActiva) }}" class="enlace-sm">Ver detalle →</a>
                    @endif
                </div>
                @if ($cliente->rutinaActiva)
                    <p class="mt-2 font-semibold text-tiza">{{ $cliente->rutinaActiva->nombre }}</p>
                    <p class="text-xs text-cemento">Objetivo: {{ $cliente->rutinaActiva->objetivo ?? 'General' }} · {{ $cliente->rutinaActiva->detalles->count() }} ejercicios</p>
                @else
                    <p class="mt-3 text-sm text-cemento">Sin rutina vigente asignada.</p>
                @endif
            </div>

            <div class="tarjeta">
                <h3 class="titulo-seccion">Últimas asistencias</h3>
                @if ($cliente->asistencias->isEmpty())
                    <p class="mt-3 text-sm text-cemento">Sin ingresos registrados.</p>
                @else
                    <ul class="mt-3 divide-y divide-linea-suave text-xs">
                        @foreach ($cliente->asistencias as $a)
                            <li class="flex justify-between py-2">
                                <span class="font-medium text-tiza">{{ \Illuminate\Support\Carbon::parse($a->fecha)->format('d/m/Y') }} ({{ $a->area }})</span>
                                <span class="text-cemento">{{ \Illuminate\Support\Carbon::parse($a->entrada_en)->format('H:i') }} - {{ $a->salida_en ? \Illuminate\Support\Carbon::parse($a->salida_en)->format('H:i') : 'En sala' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
