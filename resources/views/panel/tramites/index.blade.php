@extends('layouts.app')

@section('titulo', 'Trámites de fecha — StarFit')
@section('encabezado', 'Trámites de cambio de fecha de nacimiento')

@section('contenido')
    <div class="space-y-6">
        {{-- Solicitar nuevo cambio --}}
        <form action="{{ route('panel.tramites.store') }}" method="POST" class="tarjeta-compacta">
            @csrf
            <h2 class="text-sm font-bold text-tiza">Registrar solicitud de cambio de fecha</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-4">
                <div>
                    <label for="tramite-cliente" class="sr-only">ID del cliente</label>
                    <input id="tramite-cliente" type="number" min="1" name="cliente_id" required value="{{ old('cliente_id', request('cliente_id')) }}" placeholder="ID Cliente *"
                           class="campo-filtro">
                    @error('cliente_id') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tramite-fecha" class="sr-only">Fecha de nacimiento correcta</label>
                    <input id="tramite-fecha" type="date" name="fecha_nacimiento_nueva" required min="1900-01-02" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha_nacimiento_nueva') }}" class="campo-filtro" title="Fecha de nacimiento correcta">
                    @error('fecha_nacimiento_nueva') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tramite-motivo" class="sr-only">Motivo del cambio</label>
                    <input id="tramite-motivo" type="text" name="motivo" minlength="10" maxlength="255" required value="{{ old('motivo') }}"
                           placeholder="Motivo del cambio (mín. 10 car.) *" class="campo-filtro">
                    @error('motivo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-oscuro-sm">
                    Enviar a revisión
                </button>
            </div>
        </form>

        {{-- Listado --}}
        <div class="tarjeta-tabla">
            <div class="flex items-center justify-between border-b border-linea-suave p-5">
                <h2 class="titulo-seccion">Solicitudes registradas</h2>
                <form method="GET" action="{{ route('panel.tramites.index') }}" class="flex gap-2">
                    <label for="filtro-estado" class="sr-only">Estado</label>
                    <select id="filtro-estado" name="estado" class="campo-mini" data-enviar-al-cambiar>
                        <option value="">Todos los estados</option>
                        <option value="pendiente" @selected($estado === 'pendiente')>Pendiente</option>
                        <option value="aprobada" @selected($estado === 'aprobada')>Aprobada (lista para aplicar)</option>
                        <option value="aplicada" @selected($estado === 'aplicada')>Aplicada</option>
                        <option value="rechazada" @selected($estado === 'rechazada')>Rechazada</option>
                    </select>
                    <button type="submit" class="btn-oscuro px-3 py-1.5 text-xs">Filtrar</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Fecha actual → solicitada</th>
                            <th class="px-5 py-3">Motivo</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Aplicar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($solicitudes as $sol)
                            <tr>
                                <td class="px-5 py-3.5 font-semibold text-tiza">
                                    {{ $sol->cliente?->nombres }} {{ $sol->cliente?->apellidos }}
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">
                                    <span class="text-xs text-cemento line-through">{{ $sol->fecha_anterior?->format('d/m/Y') }}</span>
                                    → <strong>{{ $sol->fecha_nueva?->format('d/m/Y') }}</strong>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $sol->motivo }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full bg-panel-2 px-2.5 py-0.5 text-xs font-semibold capitalize text-tiza">{{ $sol->estado }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if ($sol->estado === 'aprobada')
                                        @php $cobra = (float) $sol->tarifa > 0 && ! $sol->exonerada; @endphp
                                        <form action="{{ route('panel.tramites.aplicar', $sol) }}" method="POST" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            @csrf
                                            @if ($cobra)
                                                <span class="text-xs font-semibold text-tiza-2">${{ number_format((float) $sol->tarifa, 2) }}</span>
                                                <label for="tramite-{{ $sol->id }}-metodo" class="sr-only">Método de pago</label>
                                                <select id="tramite-{{ $sol->id }}-metodo" name="metodo_pago" class="campo-mini">
                                                    <option value="efectivo">Efectivo</option>
                                                    <option value="transferencia">Transferencia</option>
                                                </select>
                                                <label for="tramite-{{ $sol->id }}-ref" class="sr-only">Referencia</label>
                                                <input id="tramite-{{ $sol->id }}-ref" type="text" name="referencia" maxlength="60" placeholder="Ref." class="campo-mini w-28">
                                            @else
                                                <span class="text-xs text-cemento">Sin cobro (exonerada)</span>
                                            @endif
                                            <button type="submit" class="btn-primario px-3 py-1.5">
                                                {{ $cobra ? 'Cobrar y aplicar' : 'Aplicar cambio' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-cemento">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="tabla-vacia">No hay trámites registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $solicitudes->links() }}</div>
        </div>
    </div>
@endsection
