@extends('layouts.app')

@section('titulo', 'Cumpleaños del mes — StarFit')
@section('encabezado', 'Cumpleaños del mes')

@section('contenido')
    <div class="tarjeta-tabla">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="tabla-cabecera">
                    <tr>
                        <th class="px-5 py-3">Día</th>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Contacto</th>
                        <th class="px-5 py-3">Edad</th>
                        <th class="px-5 py-3">Regalo cumpleaños</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-linea-suave">
                    @forelse ($clientes as $c)
                        <tr class="{{ $c->es_hoy ? 'bg-exito/15' : '' }}">
                            <td class="px-5 py-3.5 font-bold text-tiza">
                                Día {{ $c->dia }}
                                @if ($c->es_hoy)
                                    <span class="ml-1 rounded-full bg-cromo px-2 py-0.5 text-[10px] font-bold text-negro">¡HOY!</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('panel.clientes.show', $c->cliente_id) }}" class="font-semibold text-tiza hover:text-cromo">
                                    {{ $c->nombre_completo }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $c->telefono }} · {{ $c->correo }}</td>
                            <td class="px-5 py-3.5 text-tiza-2">{{ $c->edad_que_cumple }} años</td>
                            <td class="px-5 py-3.5">
                                @if ($c->apto_regalo)
                                    <span class="rounded-full bg-exito/15 px-2.5 py-0.5 text-xs font-semibold text-cromo">Apto para regalo</span>
                                @else
                                    <span class="rounded-full bg-aviso/15 px-2.5 py-0.5 text-xs font-semibold text-aviso">Fecha sin verificar / trámite abierto</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tabla-vacia">No hay cumpleaños registrados este mes.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
