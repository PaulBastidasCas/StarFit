@extends('layouts.app')

@section('titulo', 'Clientes — StarFit')
@section('encabezado', 'Directorio de clientes')

@section('contenido')
    <div class="space-y-5">
        <div class="flex flex-col justify-between gap-3 rounded-lg border border-linea bg-panel p-5 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('panel.clientes.index') }}" class="flex flex-1 flex-wrap gap-2">
                <input type="search" name="q" value="{{ $busqueda }}" aria-label="Nombre, apellido, correo o teléfono" placeholder="Nombre, apellido, correo o teléfono..."
                       class="min-w-60 flex-1 rounded-md border border-linea px-3.5 py-2 text-sm">
                <select name="semaforo" aria-label="Filtrar" class="rounded-md border border-linea px-3 py-2 text-sm" data-enviar-al-cambiar>
                    <option value="">Todos los estados</option>
                    <option value="verde" @selected($semaforo === 'verde')>Verde (Vigente)</option>
                    <option value="amarillo" @selected($semaforo === 'amarillo')>Amarillo (Por vencer)</option>
                    <option value="rojo" @selected($semaforo === 'rojo')>Rojo (Vencida)</option>
                    <option value="gris" @selected($semaforo === 'gris')>Gris (Inactiva)</option>
                    <option value="sin_membresia" @selected($semaforo === 'sin_membresia')>Sin membresía</option>
                </select>
                <button type="submit" class="btn-oscuro-sm">Buscar</button>
            </form>

            @if (in_array(auth()->user()->rol?->nombre, ['encargado', 'admin'], true))
                <a href="{{ route('panel.clientes.create') }}" class="btn-primario px-4 py-2.5 text-center text-xs">
                    + Nuevo cliente
                </a>
            @endif
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">ID</th>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Contacto</th>
                            <th class="px-5 py-3">Plan actual</th>
                            <th class="px-5 py-3">Vencimiento</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Ficha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($clientes as $c)
                            @php
                                $badge = match ($c->semaforo ?? '') {
                                    'verde' => 'bg-exito/15 text-cromo',
                                    'amarillo' => 'bg-aviso/15 text-aviso',
                                    'rojo' => 'bg-peligro/15 text-peligro',
                                    default => 'bg-panel-2 text-tiza-2',
                                };
                            @endphp
                            <tr class="hover:bg-panel-2/70">
                                <td class="px-5 py-3.5 font-mono text-xs text-cemento">#{{ $c->cliente_id }}</td>
                                <td class="px-5 py-3.5 font-semibold text-tiza">{{ $c->nombre_completo }}</td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">
                                    <p>{{ $c->correo }}</p>
                                    <p>{{ $c->telefono }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ $c->plan ?? 'Sin plan' }}</td>
                                <td class="px-5 py-3.5 text-tiza-2">
                                    {{ $c->fecha_fin ? \Illuminate\Support\Carbon::parse($c->fecha_fin)->format('d/m/Y') : '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $badge }}">
                                        {{ str_replace('_', ' ', $c->semaforo ?? 'sin membresía') }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('panel.clientes.show', $c->cliente_id) }}" class="enlace">
                                        Ver ficha →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="tabla-vacia">No se encontraron clientes.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $clientes->links() }}</div>
        </div>
    </div>
@endsection
