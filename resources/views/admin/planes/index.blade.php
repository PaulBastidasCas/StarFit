@extends('layouts.app')

@section('titulo', 'Planes de membresía — StarFit')
@section('encabezado', 'Catálogo de planes')

@section('contenido')
    <div class="space-y-5">
        <div class="flex justify-end">
            <a href="{{ route('admin.planes.create') }}" class="btn-primario px-4 py-2.5 text-xs">
                + Nuevo plan
            </a>
        </div>

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($planes as $plan)
                <article class="flex flex-col overflow-hidden rounded-lg border border-linea bg-panel">
                    <div class="aspect-video w-full bg-panel-2">
                        <x-imagen :modelo="$plan" :alt="$plan->nombre" :ancho="400" class="h-full w-full object-cover" />
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-lg font-bold text-tiza">{{ $plan->nombre }}</h2>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $plan->activo ? 'bg-exito/15 text-cromo' : 'bg-panel-2 text-tiza-2' }}">
                                {{ $plan->activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>
                        <p class="mt-1 cifra text-3xl">
                            ${{ number_format((float) $plan->precio, 2) }}
                            <span class="text-xs font-normal text-cemento">/ {{ $plan->duracion_dias }} días</span>
                        </p>
                        @if ($plan->descripcion)
                            <p class="mt-2 text-xs text-tiza-2">{{ $plan->descripcion }}</p>
                        @endif
                        <p class="mt-3 text-xs text-cemento">{{ $plan->beneficios->count() }} beneficios incluidos</p>

                        <div class="mt-5 pt-3 border-t border-linea-suave">
                            <a href="{{ route('admin.planes.edit', $plan) }}" class="btn-oscuro w-full py-2 text-center text-xs">
                                Editar plan e imagen
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@endsection
