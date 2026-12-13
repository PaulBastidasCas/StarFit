@extends('layouts.publico')

@section('titulo', $tipo === 'bloqueo' ? 'Desbloquear cuenta — StarFit' : 'Restablecer contraseña — StarFit')

@section('contenido')
    <section class="mx-auto max-w-md px-4 py-14 sm:px-6">
        <div class="tarjeta sm:p-8">
            <h1 class="titulo-pagina">
                {{ $tipo === 'bloqueo' ? 'Desbloquear cuenta' : 'Restablecer contraseña' }}
            </h1>
            <p class="mt-1.5 text-sm text-tiza-2">
                Ingresa el código de 6 dígitos enviado a tu correo y define tu nueva contraseña.
            </p>

            <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="tipo" value="{{ old('tipo', $tipo) }}">

                <div>
                    <label for="email" class="etiqueta">Correo electrónico</label>
                    <input id="email" name="email" type="email" maxlength="150" required value="{{ old('email', $email) }}"
                           class="campo">
                    @error('email') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="codigo" class="etiqueta">Código de 6 dígitos</label>
                    <input id="codigo" name="codigo" type="text" inputmode="numeric" maxlength="6" required autofocus value="{{ old('codigo') }}"
                           class="mt-1 block w-full rounded-md border border-linea px-3.5 py-2.5 text-center text-base font-bold tracking-widest focus:border-cromo focus:ring-cromo">
                    @error('codigo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="etiqueta">Nueva contraseña</label>
                    <input id="password" name="password" type="password" minlength="8" required
                           class="campo">
                    <p class="ayuda-campo">Mínimo 8 caracteres, incluyendo letras y números.</p>
                    @error('password') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="etiqueta">Confirmar nueva contraseña</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required
                           class="campo">
                </div>

                <button type="submit" class="btn-primario w-full py-3 text-sm">
                    {{ $tipo === 'bloqueo' ? 'Desbloquear y actualizar contraseña' : 'Guardar nueva contraseña' }}
                </button>
            </form>
        </div>
    </section>
@endsection
