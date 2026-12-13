{{-- Lista editable de ejercicios (crear y editar rutina). Recibe $detalles: array de filas. --}}
@php
    $detalles = $detalles ?: [['dia_semana' => 1, 'ejercicio' => '', 'series' => 4, 'repeticiones' => 12]];
@endphp
<div>
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold text-tiza">Ejercicios por día *</h2>
        <button type="button" data-agregar-fila="#ejercicios-rutina" class="btn-oscuro-sm px-3 py-1.5">
            + Agregar ejercicio
        </button>
    </div>
    <div class="mt-2 hidden grid-cols-12 gap-2 px-1 text-[11px] font-semibold text-cemento sm:grid" aria-hidden="true">
        <span class="col-span-3">Día</span>
        <span class="col-span-5">Ejercicio</span>
        <span class="col-span-2">Series</span>
        <span class="col-span-2">Repeticiones</span>
    </div>
    @error('detalles') <p class="error-campo">{{ $message }}</p> @enderror

    <div id="ejercicios-rutina" class="mt-2 space-y-2.5"
         data-filas data-plantilla="#tpl-ejercicio-rutina" data-siguiente="{{ max(array_keys($detalles)) + 1 }}" data-minimo="1">
        @foreach ($detalles as $i => $det)
            @include('panel.rutinas.partials.fila-ejercicio', ['i' => $i, 'det' => $det])
        @endforeach
    </div>
</div>

<template id="tpl-ejercicio-rutina">
    @include('panel.rutinas.partials.fila-ejercicio', ['i' => '__I__', 'det' => []])
</template>
