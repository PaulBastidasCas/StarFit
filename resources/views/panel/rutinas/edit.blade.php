@extends('layouts.app')

@section('titulo', "Editar {$rutina->nombre} — StarFit")
@section('encabezado', 'Editar rutina de entrenamiento')

@section('contenido')
    @php
        $detallesOld = old('detalles', $rutina->detalles->sortBy([['dia_semana', 'asc'], ['orden', 'asc']])->values()->map(fn ($d) => [
            'dia_semana' => $d->dia_semana,
            'ejercicio' => $d->ejercicio,
            'series' => $d->series,
            'repeticiones' => $d->repeticiones,
        ])->toArray());
    @endphp

    <div class="mx-auto max-w-4xl rounded-lg border border-linea bg-panel p-6 sm:p-8">
        <p class="mb-4 text-xs text-tiza-2">Cliente: <strong>{{ $rutina->cliente?->nombres }} {{ $rutina->cliente?->apellidos }}</strong></p>

        <form action="{{ route('panel.rutinas.update', $rutina) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="nombre" class="etiqueta">Nombre *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" required value="{{ old('nombre', $rutina->nombre) }}"
                           class="campo">
                    @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="objetivo" class="etiqueta">Objetivo</label>
                    <input id="objetivo" name="objetivo" type="text" maxlength="150" value="{{ old('objetivo', $rutina->objetivo) }}"
                           class="campo">
                    @error('objetivo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="semana_inicio" class="etiqueta">Lunes de inicio *</label>
                    <input id="semana_inicio" name="semana_inicio" type="date" required value="{{ old('semana_inicio', \Illuminate\Support\Carbon::parse($rutina->semana_inicio)->toDateString()) }}"
                           class="campo">
                    @error('semana_inicio') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="max-w-xs">
                <label for="duracion_semanas" class="etiqueta">Duración (4 a 13 semanas) *</label>
                <input id="duracion_semanas" name="duracion_semanas" type="number" min="4" max="13" required value="{{ old('duracion_semanas', $rutina->duracion_semanas) }}"
                       class="campo">
                @error('duracion_semanas') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            @include('panel.rutinas.partials.ejercicios', ['detalles' => $detallesOld])

            <div class="acciones-formulario">
                <a href="{{ route('panel.rutinas.show', $rutina) }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Actualizar rutina
                </button>
            </div>
        </form>
    </div>

@endsection
