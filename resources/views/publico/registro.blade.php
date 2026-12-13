@extends('layouts.publico')

@section('titulo', 'Crear cuenta — StarFit')

@section('contenido')
    <section class="mx-auto max-w-xl px-4 py-12 sm:px-6">
        <div class="tarjeta sm:p-8">
            <h1 class="titulo-pagina">Registro de nuevo cliente</h1>
            <p class="mt-1.5 text-sm text-tiza-2">
                Verifica tu correo con un código de 6 dígitos y completa tus datos personales para acceder al portal.
            </p>

            <form action="{{ route('registro.store') }}" method="POST" class="mt-6 space-y-5">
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

                {{-- Verificación OTP de correo --}}
                <div class="space-y-3 rounded-md border border-linea bg-panel-2 p-4" data-registro-codigo>
                    <div>
                        <label for="email" class="etiqueta">Correo electrónico *</label>
                        <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                            <input id="email" name="email" type="email" maxlength="150" required autocomplete="email" value="{{ old('email') }}"
                                   placeholder="tu.correo@ejemplo.com"
                                   class="block w-full rounded-md border border-linea bg-panel px-3.5 py-2.5 text-sm focus:border-cromo focus:ring-cromo">
                            <button type="button" id="btn-enviar-codigo" data-enviar-codigo
                                    data-url="{{ route('registro.enviar-codigo') }}"
                                    class="btn-oscuro shrink-0 px-4 py-2.5 text-xs">
                                Enviar código
                            </button>
                        </div>
                        @error('email') <p class="error-campo">{{ $message }}</p> @enderror
                    </div>

                    <div id="bloque-confirmar-otp" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="codigo_otp" class="sr-only">Código de verificación de 6 dígitos</label>
                        <input id="codigo_otp" data-campo-codigo type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Código de 6 dígitos"
                               class="block w-full rounded-md border border-linea bg-panel px-3.5 py-2 text-sm tracking-widest focus:border-cromo focus:ring-cromo">
                        <button type="button" id="btn-confirmar-codigo" data-confirmar-codigo
                                data-url="{{ route('registro.confirmar-codigo') }}"
                                class="shrink-0 cursor-pointer rounded-md border border-cromo bg-exito/15 px-4 py-2 text-xs font-semibold text-cromo transition hover:bg-exito/15 disabled:cursor-wait disabled:opacity-60">
                            Confirmar código
                        </button>
                    </div>

                    <div id="otp-feedback" data-aviso-codigo aria-live="polite"></div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="telefono" class="etiqueta">Teléfono *</label>
                        <input id="telefono" name="telefono" type="tel" maxlength="20" required value="{{ old('telefono') }}"
                               placeholder="0991234567"
                               class="campo">
                        @error('telefono') <p class="error-campo">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fecha_nacimiento" class="etiqueta">Fecha de nacimiento *</label>
                        <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" required
                               min="1900-01-02" max="{{ now()->toDateString() }}" value="{{ old('fecha_nacimiento') }}"
                               class="campo">
                        @error('fecha_nacimiento') <p class="error-campo">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="etiqueta">Contraseña *</label>
                        <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"
                               class="campo">
                        <p class="ayuda-campo">Mínimo 8 caracteres, con letras y números.</p>
                        @error('password') <p class="error-campo">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="etiqueta">Confirmar contraseña *</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"
                               class="campo">
                    </div>
                </div>

                <button type="submit" class="btn-primario w-full py-3 text-sm">
                    Completar registro
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-tiza-2">
                ¿Ya tienes cuenta?
                <a href="{{ route('login') }}" class="enlace">Inicia sesión aquí</a>
            </p>
        </div>
    </section>
@endsection
