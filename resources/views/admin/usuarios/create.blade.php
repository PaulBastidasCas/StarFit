@extends('layouts.app')

@section('titulo', 'Crear usuario — StarFit')
@section('encabezado', 'Crear cuenta de usuario')

@section('contenido')
    @php
        $rolClienteId = $roles->firstWhere('nombre', 'cliente')?->id;
        $esCliente = $rolClienteId !== null && (int) old('rol_id') === $rolClienteId;
    @endphp

    <div class="tarjeta-formulario">
        <form action="{{ route('admin.usuarios.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="rol_id" class="etiqueta">Rol *</label>
                <select id="rol_id" name="rol_id" required data-rol-cliente="{{ $rolClienteId }}" class="campo capitalize">
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected((int) old('rol_id') === $rol->id)>
                            {{ $rol->nombre }} — {{ $rol->descripcion }}
                        </option>
                    @endforeach
                </select>
                @error('rol_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div id="bloque-cliente-ficha" @class(['rounded-md border border-linea bg-panel-2 p-4', 'hidden' => ! $esCliente])>
                <label for="cliente_id" class="etiqueta">Ficha de cliente registrada en recepción *</label>
                <select id="cliente_id" name="cliente_id" @disabled(! $esCliente) class="campo">
                    <option value="">Selecciona un cliente sin cuenta...</option>
                    @foreach ($clientesSinCuenta as $cli)
                        <option value="{{ $cli->id }}" data-nombre="{{ $cli->nombres }} {{ $cli->apellidos }}" data-correo="{{ $cli->correo }}"
                                @selected((int) old('cliente_id') === $cli->id)>
                            #{{ $cli->id }} — {{ $cli->apellidos }} {{ $cli->nombres }} ({{ $cli->correo }})
                        </option>
                    @endforeach
                </select>
                <p class="ayuda-campo">La cuenta toma el nombre y el correo de la ficha; la base exige que el correo coincida.</p>
                @error('cliente_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nombre" class="etiqueta">Nombre completo *</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" required value="{{ old('nombre') }}"
                           class="campo">
                    @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="etiqueta">Correo electrónico *</label>
                    <input id="email" name="email" type="email" maxlength="150" required value="{{ old('email') }}"
                           class="campo">
                    @error('email') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="etiqueta">Contraseña *</label>
                    <input id="password" name="password" type="password" minlength="8" required
                           class="campo">
                    <p class="ayuda-campo">Mínimo 8 caracteres, letras y números.</p>
                    @error('password') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="etiqueta">Confirmar contraseña *</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required
                           class="campo">
                </div>
            </div>

            <label class="casilla-etiqueta">
                <input type="checkbox" name="activo" value="1" checked class="casilla">
                Cuenta activa
            </label>

            <div class="acciones-formulario">
                <a href="{{ route('admin.usuarios.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Crear usuario
                </button>
            </div>
        </form>
    </div>

@endsection
