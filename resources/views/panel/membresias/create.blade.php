@extends('layouts.app')

@section('titulo', 'Asignar membresía — StarFit')
@section('encabezado', 'Asignar membresía y registrar cobro')

@section('contenido')
    <div class="tarjeta-formulario">
        <form action="{{ route('panel.membresias.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="cliente_id" class="etiqueta">ID del Cliente *</label>
                <input id="cliente_id" name="cliente_id" type="number" min="1" required
                       value="{{ old('cliente_id', $clienteSeleccionado?->id) }}"
                       class="campo">
                @if ($clienteSeleccionado)
                    <p class="mt-1 text-xs font-medium text-cromo">
                        Cliente: {{ $clienteSeleccionado->nombres }} {{ $clienteSeleccionado->apellidos }} ({{ $clienteSeleccionado->correo }})
                    </p>
                @endif
                @error('cliente_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="plan_id" class="etiqueta">Plan *</label>
                <select id="plan_id" name="plan_id" required class="campo">
                    <option value="">Selecciona un plan...</option>
                    @foreach ($planes as $plan)
                        <option value="{{ $plan->id }}" @selected((int) old('plan_id') === $plan->id)>
                            {{ $plan->nombre }} — {{ $plan->duracion_dias }} días (${{ number_format((float) $plan->precio, 2) }})
                        </option>
                    @endforeach
                </select>
                @error('plan_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="monto_pagado" class="etiqueta">Monto pagado hoy (USD) *</label>
                    <input id="monto_pagado" name="monto_pagado" type="number" step="0.01" min="0.01" required value="{{ old('monto_pagado') }}"
                           class="campo">
                    @error('monto_pagado') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="metodo_pago" class="etiqueta">Método de pago *</label>
                    <select id="metodo_pago" name="metodo_pago" required class="campo">
                        <option value="efectivo" @selected(old('metodo_pago') === 'efectivo')>Efectivo</option>
                        <option value="transferencia" @selected(old('metodo_pago') === 'transferencia')>Transferencia</option>
                    </select>
                    @error('metodo_pago') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="referencia" class="etiqueta">Referencia (obligatoria si es transferencia)</label>
                    <input id="referencia" name="referencia" type="text" maxlength="60" value="{{ old('referencia') }}"
                           class="campo">
                    @error('referencia') <p class="error-campo">{{ $message }}</p> @enderror
                </div>

            </div>

            <div class="acciones-formulario">
                <a href="{{ route('panel.membresias.index') }}" class="btn-secundario">Cancelar</a>
                <button type="submit" class="btn-primario">
                    Registrar membresía y cobro
                </button>
            </div>
        </form>
    </div>
@endsection
