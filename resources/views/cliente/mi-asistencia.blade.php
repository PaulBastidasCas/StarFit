@extends('layouts.app')

@section('titulo', 'Mis asistencias — StarFit')
@section('encabezado', 'Mis asistencias')

@section('contenido')
    @if (empty($asistencias))
        <div class="rounded-lg border border-linea bg-panel p-8 text-center">
            <h2 class="titulo-seccion">Aún no registras ingresos al gimnasio</h2>
            <p class="mt-1 text-sm text-tiza-2">Cada vez que registres tu entrada en recepción, aparecerá aquí tu historial de visitas.</p>
        </div>
    @else
        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3.5">Fecha</th>
                            <th class="px-5 py-3.5">Área</th>
                            <th class="px-5 py-3.5">Hora de entrada</th>
                            <th class="px-5 py-3.5">Hora de salida</th>
                            <th class="px-5 py-3.5">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @foreach ($asistencias as $item)
                            <tr class="hover:bg-panel-2/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-tiza">
                                    {{ \Illuminate\Support\Carbon::parse($item->fecha)->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    @if ($item->area === 'zonas_humedas')
                                        <span class="rounded-full bg-agua/15 px-2.5 py-0.5 text-xs font-semibold text-agua">Zonas húmedas</span>
                                    @else
                                        <span class="rounded-full bg-exito/15 px-2.5 py-0.5 text-xs font-semibold text-cromo">Sala general</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-tiza-2">
                                    {{ \Illuminate\Support\Carbon::parse($item->entrada_en)->format('H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-tiza-2">
                                    {{ $item->salida_en ? \Illuminate\Support\Carbon::parse($item->salida_en)->format('H:i') : 'En sala' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    @if ($item->salida_en)
                                        <span class="text-xs font-medium text-cemento">Completada</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-cromo">
                                            <span class="h-2 w-2 rounded-full bg-exito-fuerte"></span>
                                            Activa
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
