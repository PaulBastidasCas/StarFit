@extends('layouts.app')

@section('titulo', 'Beneficios — StarFit')
@section('encabezado', 'Catálogo de beneficios')

@section('contenido')
    <div class="space-y-5">
        <div class="flex justify-end">
            <a href="{{ route('admin.beneficios.create') }}" class="btn-primario px-4 py-2.5 text-xs">
                + Nuevo beneficio
            </a>
        </div>

        <div class="tarjeta-tabla">
            <table class="tabla">
                <thead class="tabla-cabecera">
                    <tr>
                        <th class="px-5 py-3">Beneficio</th>
                        <th class="px-5 py-3">Descripción</th>
                        <th class="px-5 py-3">Tipo</th>
                        <th class="px-5 py-3">Planes</th>
                        <th class="px-5 py-3 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-linea-suave">
                    @forelse ($beneficios as $b)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-tiza">{{ $b->nombre }}</td>
                            <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $b->descripcion ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                @if ($b->es_zona_humeda)
                                    <span class="rounded-full bg-agua/15 px-2.5 py-0.5 text-xs font-semibold text-agua">Zona húmeda</span>
                                @else
                                    <span class="rounded-full bg-panel-2 px-2.5 py-0.5 text-xs font-semibold text-tiza-2">General</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-tiza-2">{{ $b->planes_count }} planes</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.beneficios.edit', $b) }}" class="enlace-sm">Editar</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tabla-vacia">No hay beneficios registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
