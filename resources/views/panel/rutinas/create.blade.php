@extends('layouts.app')

@section('titulo', 'Nueva rutina — StarFit')
@section('encabezado', 'Crear rutina de entrenamiento')

@section('contenido')
    @php
        $proximoLunes = now('America/Guayaquil')->isMonday()
            ? now('America/Guayaquil')->toDateString()
            : now('America/Guayaquil')->next(\Carbon\CarbonInterface::MONDAY)->toDateString();
        $detallesOld = old('detalles', [['dia_semana' => 1, 'ejercicio' => '', 'series' => 4, 'repeticiones' => 12]]);
    @endphp

    <div class="mx-auto max-w-4xl rounded-lg border border-linea bg-panel p-6 sm:p-8">
        <form action="{{ route('panel.rutinas.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="cliente_id" class="etiqueta">ID Cliente *</label>
                    <input id="cliente_id" name="cliente_id" type="number" min="1" required
                           value="{{ old('cliente_id', $clienteSeleccionado?->id) }}"
                           class="campo">
                    @if ($clienteSeleccionado)
                        <p class="mt-1 text-xs font-medium text-cromo">{{ $clienteSeleccionado->nombres }} {{ $clienteSeleccionado->apellidos }}</p>
                    @endif
                    @error('cliente_id') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nombre" class="etiqueta">Nombre de la rutina *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" required value="{{ old('nombre') }}"
                           placeholder="Ej. Hipertrofia Tren Superior / Inferior"
                           class="campo">
                    @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="objetivo" class="etiqueta">Objetivo</label>
                    <input id="objetivo" name="objetivo" type="text" maxlength="150" value="{{ old('objetivo') }}"
                           placeholder="Ej. Fuerza e hipertrofia"
                           class="campo">
                </div>

                <div>
                    <label for="semana_inicio" class="etiqueta">Lunes de inicio *</label>
                    <input id="semana_inicio" name="semana_inicio" type="date" required value="{{ old('semana_inicio', $proximoLunes) }}"
                           class="campo">
                    @error('semana_inicio') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="duracion_semanas" class="etiqueta">Duración (4 a 13 semanas) *</label>
                    <input id="duracion_semanas" name="duracion_semanas" type="number" min="4" max="13" required value="{{ old('duracion_semanas', 4) }}"
                           class="campo">
                    @error('duracion_semanas') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            @include('panel.rutinas.partials.ejercicios', ['detalles' => $detallesOld])

            <div class="acciones-formulario">
                <a href="{{ route('panel.rutinas.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar rutina
                </button>
            </div>
        </form>
    </div>

@endsection
