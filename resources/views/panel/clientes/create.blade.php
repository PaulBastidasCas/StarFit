@extends('layouts.app')

@section('titulo', 'Registrar cliente — StarFit')
@section('encabezado', 'Registrar nuevo cliente en recepción')

@section('contenido')
    <div class="tarjeta-formulario">
        <form action="{{ route('panel.clientes.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nombres" class="etiqueta">Nombres *</label>
                    <input id="nombres" name="nombres" type="text" maxlength="80" required value="{{ old('nombres') }}"
                           class="campo">
                    @error('nombres') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="apellidos" class="etiqueta">Apellidos *</label>
                    <input id="apellidos" name="apellidos" type="text" maxlength="80" required value="{{ old('apellidos') }}"
                           class="campo">
                    @error('apellidos') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="correo" class="etiqueta">Correo electrónico *</label>
                    <input id="correo" name="correo" type="email" maxlength="150" required value="{{ old('correo') }}"
                           class="campo">
                    @error('correo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="telefono" class="etiqueta">Teléfono *</label>
                    <input id="telefono" name="telefono" type="tel" maxlength="20" required value="{{ old('telefono') }}"
                           class="campo">
                    @error('telefono') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="fecha_nacimiento" class="etiqueta">Fecha de nacimiento *</label>
                <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" required
                       min="1900-01-02" max="{{ now()->toDateString() }}" value="{{ old('fecha_nacimiento') }}"
                       class="campo">
                <p class="mt-1 text-xs text-cemento">Al registrarse en recepción, la fecha queda verificada automáticamente.</p>
                @error('fecha_nacimiento') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="acciones-formulario">
                <a href="{{ route('panel.clientes.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar cliente
                </button>
            </div>
        </form>
    </div>
@endsection
