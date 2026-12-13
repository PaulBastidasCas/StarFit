@extends('layouts.app')

@section('titulo', 'Alertas de vencimiento — StarFit')
@section('encabezado', 'Membresías por vencer y vencidas')

@section('contenido')
    <div class="space-y-5">
        <form method="GET" action="{{ route('panel.alertas.vencimientos') }}" class="flex items-center gap-3 rounded-lg border border-linea bg-panel p-4">
            <label for="dias" class="text-xs font-semibold text-tiza-2">Mostrar próximas a vencer en los siguientes:</label>
            <select id="dias" name="dias" data-enviar-al-cambiar class="rounded-md border border-linea px-3 py-1.5 text-xs">
                @for ($d = 1; $d <= 7; $d++)
                    <option value="{{ $d }}" @selected($dias === $d)>{{ $d }} {{ $d === 1 ? 'día' : 'días' }}</option>
                @endfor
            </select>
        </form>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Plan</th>
                            <th class="px-5 py-3">Vencimiento</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Renovar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($membresias as $m)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('panel.clientes.show', $m->cliente_id) }}" class="font-semibold text-tiza hover:text-cromo">
                                        {{ $m->nombre_completo }}
                                    </a>
                                    <p class="text-xs text-cemento">{{ $m->telefono }} · {{ $m->correo }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ $m->plan }}</td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ \Illuminate\Support\Carbon::parse($m->fecha_fin)->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($m->semaforo === 'rojo')
                                        <span class="rounded-full bg-peligro/15 px-2.5 py-0.5 text-xs font-bold text-peligro">Vencida</span>
                                    @else
                                        <span class="rounded-full bg-aviso/15 px-2.5 py-0.5 text-xs font-bold text-aviso">Vence en {{ $m->dias_restantes }} d.</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('panel.membresias.create', ['cliente_id' => $m->cliente_id]) }}" class="btn-primario px-3 py-1.5 text-xs">
                                        Renovar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="tabla-vacia">Sin membresías vencidas o próximas a vencer.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
