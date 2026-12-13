@extends('layouts.app')

@section('titulo', "Editar {$promocion->titulo} — StarFit")
@section('encabezado', 'Editar promoción')

@section('contenido')
    <div class="grid gap-6 lg:grid-cols-3">
        <form action="{{ route('admin.promociones.update', $promocion) }}" method="POST" class="space-y-5 rounded-lg border border-linea bg-panel p-6 lg:col-span-2">
            @csrf
            @method('PUT')

            <div>
                <label for="titulo" class="etiqueta">Título *</label>
                <input id="titulo" name="titulo" type="text" maxlength="100" required value="{{ old('titulo', $promocion->titulo) }}"
                       class="campo">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="plan_id" class="etiqueta">Plan aplicable</label>
                    <select id="plan_id" name="plan_id" class="campo">
                        <option value="">General / Todos los planes</option>
                        @foreach ($planes as $plan)
                            <option value="{{ $plan->id }}" @selected((int) old('plan_id', $promocion->plan_id) === $plan->id)>{{ $plan->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="descuento_pct" class="etiqueta">Porcentaje de descuento</label>
                    <input id="descuento_pct" name="descuento_pct" type="number" step="0.01" min="0.01" max="100" value="{{ old('descuento_pct', $promocion->descuento_pct) }}"
                           class="campo">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="fecha_inicio" class="etiqueta">Fecha de inicio *</label>
                    <input id="fecha_inicio" name="fecha_inicio" type="date" required value="{{ old('fecha_inicio', \Illuminate\Support\Carbon::parse($promocion->fecha_inicio)->toDateString()) }}"
                           class="campo">
                </div>

                <div>
                    <label for="fecha_fin" class="etiqueta">Fecha de fin *</label>
                    <input id="fecha_fin" name="fecha_fin" type="date" required value="{{ old('fecha_fin', \Illuminate\Support\Carbon::parse($promocion->fecha_fin)->toDateString()) }}"
                           class="campo">
                </div>
            </div>

            <div>
                <label for="descripcion" class="etiqueta">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="2" maxlength="500" class="mt-1 block w-full rounded-md border border-linea px-3.5 py-2 text-sm">{{ old('descripcion', $promocion->descripcion) }}</textarea>
            </div>

            <div>
                <label for="condiciones" class="etiqueta">Condiciones</label>
                <input id="condiciones" name="condiciones" type="text" maxlength="300" value="{{ old('condiciones', $promocion->condiciones) }}"
                       class="campo">
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="activa" value="1" @checked(old('activa', $promocion->activa)) class="casilla">
                Promoción activa
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('admin.promociones.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar cambios
                </button>
            </div>
        </form>

        <x-gestion-imagen :modelo="$promocion" titulo="Banner de la promoción"
            :ruta-actualizar="route('admin.promociones.imagen.actualizar', $promocion)"
            :ruta-quitar="route('admin.promociones.imagen.quitar', $promocion)" />
    </div>
@endsection
