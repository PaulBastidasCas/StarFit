{{--
    Una fila de ejercicio. $i es el índice (número) o '__I__' dentro de la plantilla
    que usa resources/js/modulos/filas-dinamicas.js para agregar filas nuevas.
--}}
@php
    $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    $det = $det ?? [];
@endphp

<div class="grid gap-2 sm:grid-cols-12" data-fila>
    <div class="sm:col-span-3">
        <label for="det-{{ $i }}-dia" class="sr-only">Día</label>
        <select id="det-{{ $i }}-dia" name="detalles[{{ $i }}][dia_semana]" class="campo-compacto">
            @foreach ($dias as $num => $nom)
                <option value="{{ $num }}" @selected((int) ($det['dia_semana'] ?? 1) === $num)>{{ $nom }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-5">
        <label for="det-{{ $i }}-ejercicio" class="sr-only">Ejercicio</label>
        <input id="det-{{ $i }}-ejercicio" type="text" name="detalles[{{ $i }}][ejercicio]" maxlength="100" required
               value="{{ $det['ejercicio'] ?? '' }}" placeholder="Nombre del ejercicio" class="campo-compacto">
        @error("detalles.{$i}.ejercicio") <p class="error-campo">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="det-{{ $i }}-series" class="sr-only">Series</label>
        <input id="det-{{ $i }}-series" type="number" name="detalles[{{ $i }}][series]" min="1" max="20" required
               value="{{ $det['series'] ?? 4 }}" placeholder="Series" class="campo-compacto">
        @error("detalles.{$i}.series") <p class="error-campo">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <div class="flex items-center gap-1">
            <label for="det-{{ $i }}-reps" class="sr-only">Repeticiones</label>
            <input id="det-{{ $i }}-reps" type="number" name="detalles[{{ $i }}][repeticiones]" min="1" max="1000" required
                   value="{{ $det['repeticiones'] ?? 12 }}" placeholder="Reps" class="campo-compacto">
            <button type="button" data-quitar-fila class="btn-quitar-fila" aria-label="Quitar ejercicio">✕</button>
        </div>
        @error("detalles.{$i}.repeticiones") <p class="error-campo">{{ $message }}</p> @enderror
    </div>
</div>
