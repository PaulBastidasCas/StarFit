@extends('layouts.publico')

@section('titulo', 'Iniciar sesión — StarFit')

@section('contenido')
    <section class="mx-auto max-w-md px-4 py-14 sm:px-6">
        <div class="tarjeta sm:p-8">
            <h1 class="titulo-pagina">Iniciar sesión</h1>
            <p class="mt-1 text-sm text-tiza-2">Ingresa con tu correo electrónico y contraseña.</p>

            <form action="{{ route('login.store') }}" method="POST" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="etiqueta">Correo electrónico</label>
                    <input id="email" name="email" type="email" maxlength="150" required autofocus value="{{ old('email') }}"
                           class="campo">
                    @error('email') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="etiqueta">Contraseña</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-cromo hover:underline">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>
                    <input id="password" name="password" type="password" required
                           class="campo">
                    @error('password') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-xs text-tiza-2">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                           class="casilla">
                    Mantener sesión iniciada
                </label>

                <button type="submit" class="btn-primario w-full py-3 text-sm">
                    Entrar
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-tiza-2">
                ¿Aún no tienes cuenta?
                <a href="{{ route('registro.create') }}" class="enlace">Regístrate aquí</a>
            </p>
        </div>
    </section>
@endsection
