@extends('layouts.app')

@section('titulo', 'Editar cliente — StarFit')
@section('encabezado', 'Editar datos de contacto')

@section('contenido')
    <div class="tarjeta-formulario">
        <form action="{{ route('panel.clientes.update', $cliente) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nombres" class="etiqueta">Nombres *</label>
                    <input id="nombres" name="nombres" type="text" maxlength="80" required value="{{ old('nombres', $cliente->nombres) }}"
                           class="campo">
                    @error('nombres') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="apellidos" class="etiqueta">Apellidos *</label>
                    <input id="apellidos" name="apellidos" type="text" maxlength="80" required value="{{ old('apellidos', $cliente->apellidos) }}"
                           class="campo">
                    @error('apellidos') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="correo" class="etiqueta">Correo electrónico *</label>
                    <input id="correo" name="correo" type="email" maxlength="150" required value="{{ old('correo', $cliente->correo) }}"
                           class="campo">
                    @error('correo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="telefono" class="etiqueta">Teléfono *</label>
                    <input id="telefono" name="telefono" type="tel" maxlength="20" required value="{{ old('telefono', $cliente->telefono) }}"
                           class="campo">
                    @error('telefono') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="acciones-formulario">
                <a href="{{ route('panel.clientes.show', $cliente) }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Actualizar datos
                </button>
            </div>
        </form>
    </div>
@endsection
