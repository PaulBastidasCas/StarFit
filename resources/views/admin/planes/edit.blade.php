@extends('layouts.app')

@section('titulo', "Editar {$plan->nombre} — StarFit")
@section('encabezado', "Editar plan: {$plan->nombre}")

@section('contenido')

    <div class="grid gap-6 lg:grid-cols-3">
        <form action="{{ route('admin.planes.update', $plan) }}" method="POST" class="space-y-5 rounded-lg border border-linea bg-panel p-6 lg:col-span-2">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="nombre" class="etiqueta">Nombre *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="60" required value="{{ old('nombre', $plan->nombre) }}"
                           class="campo">
                </div>

                <div>
                    <label for="duracion_dias" class="etiqueta">Duración (días) *</label>
                    <input id="duracion_dias" name="duracion_dias" type="number" min="1" max="3660" required value="{{ old('duracion_dias', $plan->duracion_dias) }}"
                           class="campo">
                </div>

                <div>
                    <label for="precio" class="etiqueta">Precio (USD) *</label>
                    <input id="precio" name="precio" type="number" step="0.01" min="0.01" required value="{{ old('precio', $plan->precio) }}"
                           class="campo">
                </div>
            </div>

            <div>
                <label for="descripcion" class="etiqueta">Descripción</label>
                <input id="descripcion" name="descripcion" type="text" maxlength="255" value="{{ old('descripcion', $plan->descripcion) }}"
                       class="campo">
            </div>

            <div>
                <h2 class="text-sm font-bold text-tiza">Beneficios del plan</h2>
                <div class="mt-3 space-y-2.5">
                    @php
                        // Tras un error de validación se respetan las casillas que el usuario marcó.
                        $seleccion = old('beneficios') !== null
                            ? collect(old('beneficios'))->filter(fn ($x) => ! empty($x['beneficio_id']))->mapWithKeys(fn ($x) => [(int) $x['beneficio_id'] => (string) ($x['detalle'] ?? '')])
                            : $plan->beneficios->mapWithKeys(fn ($b) => [$b->id => (string) $b->pivot->detalle]);
                    @endphp
                    @foreach ($beneficios as $idx => $b)
                        @php $marcado = $seleccion->has($b->id); @endphp
                        <div class="flex flex-col gap-2 rounded-md border border-linea p-3 sm:flex-row sm:items-center" data-beneficio>
                            <label class="flex flex-1 items-center gap-2 text-sm font-medium text-tiza">
                                <input type="checkbox" name="beneficios[{{ $idx }}][beneficio_id]" value="{{ $b->id }}"
                                       @checked($marcado) class="casilla">
                                {{ $b->nombre }}
                            </label>
                            <label for="detalle-ben-{{ $b->id }}" class="sr-only">Detalle de {{ $b->nombre }}</label>
                            <input id="detalle-ben-{{ $b->id }}" type="text" name="beneficios[{{ $idx }}][detalle]" maxlength="150"
                                   value="{{ $seleccion->get($b->id, '') }}" @disabled(! $marcado) data-detalle-beneficio
                                   placeholder="Condición o detalle (ej. acceso libre)"
                                   class="campo-mini sm:w-64">
                        </div>
                    @endforeach
                </div>
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="activo" value="1" @checked(old('activo', $plan->activo)) class="casilla">
                Plan activo
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('admin.planes.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar cambios
                </button>
            </div>
        </form>

        <x-gestion-imagen :modelo="$plan" titulo="Imagen del plan"
            :ruta-actualizar="route('admin.planes.imagen.actualizar', $plan)"
            :ruta-quitar="route('admin.planes.imagen.quitar', $plan)" />
    </div>
@endsection
