@extends('layouts.app')

@section('titulo', 'Editar beneficio — StarFit')
@section('encabezado', "Editar beneficio: {$beneficio->nombre}")

@section('contenido')
    <div class="mx-auto max-w-xl rounded-lg border border-linea bg-panel p-6 sm:p-8">
        <form action="{{ route('admin.beneficios.update', $beneficio) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="nombre" class="etiqueta">Nombre *</label>
                <input id="nombre" name="nombre" type="text" maxlength="80" required value="{{ old('nombre', $beneficio->nombre) }}"
                       class="campo">
                @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="descripcion" class="etiqueta">Descripción</label>
                <input id="descripcion" name="descripcion" type="text" maxlength="255" value="{{ old('descripcion', $beneficio->descripcion) }}"
                       class="campo">
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="es_zona_humeda" value="1" @checked(old('es_zona_humeda', $beneficio->es_zona_humeda)) class="casilla">
                Corresponde a zonas húmedas
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('admin.beneficios.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
