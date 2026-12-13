@extends('layouts.publico')

@section('titulo', 'Recuperar contraseña — StarFit')

@section('contenido')
    <section class="mx-auto max-w-md px-4 py-14 sm:px-6">
        <div class="tarjeta sm:p-8">
            <h1 class="titulo-pagina">Recuperar contraseña</h1>
            <p class="mt-1.5 text-sm text-tiza-2">
                Ingresa tu correo registrado y te enviaremos un código de 6 dígitos para crear una nueva contraseña.
            </p>

            <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="etiqueta">Correo electrónico</label>
                    <input id="email" name="email" type="email" maxlength="150" required autofocus value="{{ old('email') }}"
                           class="campo">
                    @error('email') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-primario w-full py-3 text-sm">
                    Enviar código de verificación
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-tiza-2">
                <a href="{{ route('login') }}" class="font-semibold text-tiza hover:underline">← Volver a iniciar sesión</a>
            </p>
        </div>
    </section>
@endsection
