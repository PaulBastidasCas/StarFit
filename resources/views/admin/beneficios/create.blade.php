@extends('layouts.app')

@section('titulo', 'Nuevo beneficio — StarFit')
@section('encabezado', 'Registrar beneficio')

@section('contenido')
    <div class="mx-auto max-w-xl rounded-lg border border-linea bg-panel p-6 sm:p-8">
        <form action="{{ route('admin.beneficios.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="nombre" class="etiqueta">Nombre *</label>
                <input id="nombre" name="nombre" type="text" maxlength="80" required value="{{ old('nombre') }}"
                       class="campo">
                @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="descripcion" class="etiqueta">Descripción</label>
                <input id="descripcion" name="descripcion" type="text" maxlength="255" value="{{ old('descripcion') }}"
                       class="campo">
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="es_zona_humeda" value="1" @checked(old('es_zona_humeda')) class="casilla">
                Corresponde a zonas húmedas (sauna, turco, hidromasaje)
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('admin.beneficios.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar beneficio
                </button>
            </div>
        </form>
    </div>
@endsection
