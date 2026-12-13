@extends('layouts.app')

@section('titulo', 'Editar usuario — StarFit')
@section('encabezado', "Editar usuario: {$usuario->nombre}")

@section('contenido')
    <div class="tarjeta-formulario">
        <form action="{{ route('admin.usuarios.update', $usuario) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="rol_id" class="etiqueta">Rol *</label>
                <select id="rol_id" name="rol_id" required class="mt-1 block w-full rounded-md border border-linea px-3.5 py-2.5 text-sm capitalize">
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected((int) old('rol_id', $usuario->rol_id) === $rol->id)>
                            {{ $rol->nombre }} — {{ $rol->descripcion }}
                        </option>
                    @endforeach
                </select>
                @error('rol_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nombre" class="etiqueta">Nombre *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" required value="{{ old('nombre', $usuario->nombre) }}"
                           class="campo">
                    @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="etiqueta">Correo electrónico *</label>
                    <input id="email" name="email" type="email" maxlength="150" required value="{{ old('email', $usuario->email) }}"
                           class="campo">
                    @error('email') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="etiqueta">Nueva contraseña (dejar vacío para no cambiar)</label>
                    <input id="password" name="password" type="password" minlength="8"
                           class="campo">
                    @error('password') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="etiqueta">Confirmar nueva contraseña</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8"
                           class="campo">
                </div>
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="activo" value="1" @checked(old('activo', $usuario->activo)) class="casilla">
                Cuenta activa
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('admin.usuarios.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
