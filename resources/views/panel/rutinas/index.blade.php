@extends('layouts.app')

@section('titulo', 'Rutinas — StarFit')
@section('encabezado', 'Rutinas de entrenamiento')

@section('contenido')
    <div class="space-y-5">
        <div class="flex flex-col justify-between gap-3 rounded-lg border border-linea bg-panel p-5 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('panel.rutinas.index') }}" class="flex flex-1 gap-2">
                <input type="search" name="q" value="{{ $busqueda }}" aria-label="Buscar por rutina o cliente" placeholder="Buscar por rutina o cliente..."
                       class="min-w-60 flex-1 rounded-md border border-linea px-3.5 py-2 text-sm">
                <button type="submit" class="btn-oscuro-sm">Buscar</button>
            </form>

            <a href="{{ route('panel.rutinas.create') }}" class="btn-primario px-4 py-2.5 text-center text-xs">
                + Nueva rutina
            </a>
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Rutina</th>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3">Inicio / Duración</th>
                            <th class="px-5 py-3">Entrenador</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($rutinas as $r)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('panel.rutinas.show', $r) }}" class="font-semibold text-tiza hover:text-cromo">{{ $r->nombre }}</a>
                                    @if ($r->objetivo)
                                        <p class="text-xs text-cemento">{{ $r->objetivo }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ $r->cliente?->nombres }} {{ $r->cliente?->apellidos }}</td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">
                                    {{ \Illuminate\Support\Carbon::parse($r->semana_inicio)->format('d/m/Y') }} ({{ $r->duracion_semanas }} sem.)
                                </td>
                                <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $r->entrenador?->nombre }}</td>
                                <td class="px-5 py-3.5 text-right text-xs space-x-2">
                                    <a href="{{ route('panel.rutinas.show', $r) }}" class="font-semibold text-tiza-2 hover:underline">Ver</a>
                                    <a href="{{ route('panel.rutinas.edit', $r) }}" class="enlace">Editar</a>
                                    <a href="{{ route('panel.rutinas.pdf', $r) }}" target="_blank" class="font-semibold text-agua hover:underline">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="tabla-vacia">No hay rutinas registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $rutinas->links() }}</div>
        </div>
    </div>
@endsection
