@extends('layouts.app')

@section('titulo', 'Control de asistencia — StarFit')
@section('encabezado', 'Control de asistencia diaria')

@section('contenido')
    @php $esRecepcion = in_array(auth()->user()->rol?->nombre, ['encargado', 'admin'], true); @endphp

    <div class="space-y-6">
        {{-- Indicadores de aforo y alertas --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="tarjeta-compacta">
                <p class="text-xs font-semibold text-cemento">En sala ahora</p>
                <p class="mt-3 cifra">{{ $enSala }}</p>
                <p class="mt-1 text-xs text-cemento">Clientes con entrada abierta hoy</p>
            </div>

            @foreach ($aforo as $item)
                <div class="tarjeta-compacta">
                    <p class="text-xs font-semibold text-cemento">
                        {{ $item->area === 'zonas_humedas' ? 'Zonas húmedas' : 'Sala general' }}
                    </p>
                    <p class="mt-3 cifra">
                        {{ $item->personas_dentro }}
                        @if ($item->aforo_maximo > 0)
                            <span class="text-base font-semibold text-cemento">/ {{ $item->aforo_maximo }}</span>
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-cemento">
                        {{ $item->aforo_maximo > 0 ? "Disponibles: {$item->disponible}" : 'Sin límite de aforo' }}
                    </p>
                </div>
            @endforeach

            <a href="{{ route('panel.alertas.vencimientos') }}" class="rounded-lg border border-aviso/30 bg-aviso/15 p-5 transition hover:bg-aviso/15">
                <p class="text-xs font-semibold text-aviso">Alertas de membresía</p>
                <div class="mt-2 flex items-baseline gap-4">
                    <div>
                        <span class="cifra text-3xl text-aviso">{{ $alertasVencimiento->por_vencer ?? 0 }}</span>
                        <span class="text-xs text-aviso">por vencer</span>
                    </div>
                    <div>
                        <span class="cifra text-3xl text-peligro">{{ $alertasVencimiento->vencidas ?? 0 }}</span>
                        <span class="text-xs text-peligro">vencidas</span>
                    </div>
                </div>
                <p class="mt-1 text-xs font-medium text-aviso underline">Ver detalle →</p>
            </a>
        </div>

        {{-- Registro rápido de entrada + resumen del día --}}
        <div class="grid gap-6 lg:grid-cols-3">
            @if ($esRecepcion)
                <form action="{{ route('panel.asistencia.entrada') }}" method="POST" class="rounded-lg border border-linea bg-panel p-5 lg:col-span-2">
                    @csrf
                    <h2 class="text-sm font-bold text-tiza">Registrar entrada</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="cliente_id" class="etiqueta">ID Cliente *</label>
                            <input id="cliente_id" name="cliente_id" type="number" min="1" required value="{{ old('cliente_id', request('cliente_id')) }}"
                                   placeholder="Ej. 15"
                                   class="mt-1 block w-full rounded-md border border-linea px-3 py-2 text-sm">
                            @error('cliente_id') <p class="error-campo">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="area" class="etiqueta">Área *</label>
                            <select id="area" name="area" class="mt-1 block w-full rounded-md border border-linea px-3 py-2 text-sm">
                                <option value="general" @selected(old('area') === 'general')>Sala general</option>
                                <option value="zonas_humedas" @selected(old('area') === 'zonas_humedas')>Zonas húmedas</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="btn-primario w-full px-4 py-2 text-sm">
                                Marcar entrada
                            </button>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-cemento">
                        ¿No recuerdas el ID? Búscalo en <a href="{{ route('panel.clientes.index') }}" class="font-semibold text-cromo underline">Clientes</a>.
                    </p>
                </form>
            @endif

            <div class="rounded-lg border border-linea bg-panel p-5 {{ $esRecepcion ? '' : 'lg:col-span-3' }}">
                <h2 class="text-sm font-bold text-tiza">Resumen del día</h2>
                @if ($resumenDia->isEmpty())
                    <p class="mt-3 text-xs text-cemento">Aún no hay ingresos registrados hoy.</p>
                @else
                    <ul class="mt-3 space-y-2 text-xs">
                        @foreach ($resumenDia as $res)
                            <li class="flex items-center justify-between rounded-lg bg-panel-2 px-3 py-2">
                                <span class="font-semibold text-tiza">{{ $res->area === 'zonas_humedas' ? 'Zonas húmedas' : 'Sala general' }}</span>
                                <span class="text-tiza-2">{{ $res->ingresos }} ingresos ({{ $res->clientes_distintos }} socios)</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Listado de asistencias de hoy --}}
        <div class="tarjeta-tabla">
            <div class="flex flex-col justify-between gap-3 border-b border-linea-suave p-5 sm:flex-row sm:items-center">
                <h2 class="titulo-seccion">Asistencias de hoy</h2>
                <form method="GET" action="{{ route('panel.asistencia.hoy') }}" class="flex gap-2">
                    <label for="buscar-asistencia" class="sr-only">Buscar por nombre o teléfono</label>
                    <input id="buscar-asistencia" type="search" name="q" value="{{ $busqueda }}" placeholder="Buscar por nombre o teléfono..."
                           class="rounded-md border border-linea px-3.5 py-2 text-sm">
                    <button type="submit" class="btn-oscuro-sm">Filtrar</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Plan vigente</th>
                            <th class="px-5 py-3">Área</th>
                            <th class="px-5 py-3">Entrada</th>
                            <th class="px-5 py-3">Salida</th>
                            <th class="px-5 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($asistencias as $asistencia)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('panel.clientes.show', $asistencia->cliente_id) }}" class="font-semibold text-tiza hover:text-cromo">
                                        {{ $asistencia->cliente?->nombres }} {{ $asistencia->cliente?->apellidos }}
                                    </a>
                                    <p class="text-xs text-cemento">ID #{{ $asistencia->cliente_id }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">
                                    {{ $asistencia->cliente?->membresiaActiva?->plan?->nombre ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $asistencia->area === 'zonas_humedas' ? 'bg-agua/15 text-agua' : 'bg-exito/15 text-cromo' }}">
                                        {{ $asistencia->area === 'zonas_humedas' ? 'Zonas húmedas' : 'General' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ \Illuminate\Support\Carbon::parse($asistencia->entrada_en)->format('H:i') }}</td>
                                <td class="px-5 py-3.5 text-tiza-2">
                                    {{ $asistencia->salida_en ? \Illuminate\Support\Carbon::parse($asistencia->salida_en)->format('H:i') : 'En sala' }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if (! $asistencia->salida_en && $esRecepcion)
                                        <form action="{{ route('panel.asistencia.salida', $asistencia) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="cursor-pointer rounded-lg border border-linea bg-panel px-3 py-1.5 text-xs font-semibold text-tiza hover:bg-panel-2">
                                                Marcar salida
                                            </button>
                                        </form>
                                    @elseif ($asistencia->salida_en)
                                        <span class="text-xs text-cemento">Cerrada</span>
                                    @else
                                        <span class="text-xs text-cemento">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="tabla-vacia">No se encontraron registros para hoy.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $asistencias->links() }}</div>
        </div>
    </div>
@endsection
