@extends('layouts.app')

@section('titulo', 'Mejorar membresía — StarFit')
@section('encabezado', 'Mejorar plan de membresía')

@section('contenido')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="tarjeta-compacta">
            <p class="text-xs font-semibold text-cemento">Membresía actual</p>
            <h2 class="mt-1 text-lg font-bold text-tiza">{{ $membresia->cliente?->nombres }} {{ $membresia->cliente?->apellidos }}</h2>
            <p class="text-sm text-tiza-2">
                Plan actual: <strong>{{ $membresia->plan?->nombre }}</strong> (${{ number_format((float) $membresia->precio, 2) }})
                · Vence: {{ \Illuminate\Support\Carbon::parse($membresia->fecha_fin)->format('d/m/Y') }}
            </p>
        </div>

        <form action="{{ route('panel.membresias.mejorar', $membresia) }}" method="POST" class="space-y-5 rounded-lg border border-linea bg-panel p-6">
            @csrf

            <div>
                <label for="plan_nuevo_id" class="etiqueta">Nuevo plan *</label>
                <select id="plan_nuevo_id" name="plan_nuevo_id" required
                        data-cotizar-url="{{ route('panel.membresias.cotizar-mejora', $membresia) }}" class="campo">
                    <option value="">{{ $planesDisponibles->isEmpty() ? 'No hay planes de mayor precio disponibles' : 'Selecciona el plan superior...' }}</option>
                    @foreach ($planesDisponibles as $plan)
                        <option value="{{ $plan->id }}" @selected((int) old('plan_nuevo_id') === $plan->id)>
                            {{ $plan->nombre }} — {{ $plan->duracion_dias }} días (${{ number_format((float) $plan->precio, 2) }})
                        </option>
                    @endforeach
                </select>
                @error('plan_nuevo_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            {{-- Cotización de la base (resources/js/modulos/mejora-plan.js) --}}
            <div class="hidden rounded-md border border-exito/30 bg-exito/15 p-4 text-sm" data-cotizacion aria-live="polite">
                <p class="text-xs font-semibold text-cromo">Cotización de la mejora</p>
                <dl class="mt-2 grid gap-2 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-cemento">Crédito por días no usados</dt>
                        <dd class="font-semibold text-tiza" data-cotizacion-credito>—</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-cemento">A cobrar ahora</dt>
                        <dd class="text-lg font-extrabold text-cromo" data-cotizacion-monto>—</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-cemento">Nueva vigencia</dt>
                        <dd class="font-semibold text-tiza" data-cotizacion-vigencia>—</dd>
                    </div>
                </dl>
                <p class="mt-2 text-xs font-semibold text-peligro" data-cotizacion-error></p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="metodo_pago" class="etiqueta">Método de pago *</label>
                    <select id="metodo_pago" name="metodo_pago" required class="campo">
                        <option value="efectivo" @selected(old('metodo_pago') === 'efectivo')>Efectivo</option>
                        <option value="transferencia" @selected(old('metodo_pago') === 'transferencia')>Transferencia</option>
                    </select>
                    @error('metodo_pago') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="referencia" class="etiqueta">Referencia (solo transferencia)</label>
                    <input id="referencia" name="referencia" type="text" maxlength="60" value="{{ old('referencia') }}"
                           class="campo">
                    @error('referencia') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="acciones-formulario">
                <a href="{{ route('panel.clientes.show', $membresia->cliente_id) }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Aplicar mejora
                </button>
            </div>
        </form>
    </div>
@endsection
