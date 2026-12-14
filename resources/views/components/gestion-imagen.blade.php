{{--
    Tarjeta para subir, reemplazar o quitar la imagen (Cloudinary) de un plan,
    una promoción o un producto. Uso:
    <x-gestion-imagen :modelo="$plan" titulo="Imagen del plan"
        :ruta-actualizar="route('admin.planes.imagen.actualizar', $plan)"
        :ruta-quitar="route('admin.planes.imagen.quitar', $plan)" />
--}}
@props([
    'modelo',
    'rutaActualizar',
    'rutaQuitar',
    'titulo' => 'Imagen',
])

<div class="tarjeta">
    <h2 class="titulo-seccion">{{ $titulo }}</h2>
    <div class="mt-3 overflow-hidden rounded-md border border-linea-suave bg-panel-2">
        <x-imagen :modelo="$modelo" :ancho="400" :alt="$titulo" class="h-44 w-full object-cover" />
    </div>

    <form action="{{ $rutaActualizar }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-2">
        @csrf
        <label for="imagen" class="sr-only">Archivo de imagen (JPG, PNG o WEBP, máximo 2 MB)</label>
        <input id="imagen" type="file" name="imagen" accept="image/jpeg,image/png,image/webp" required class="block w-full text-xs text-tiza-2">
        <p class="ayuda-campo">JPG, PNG o WEBP. Máximo 2 MB.</p>
        @error('imagen') <p class="error-campo">{{ $message }}</p> @enderror
        <button type="submit" class="btn-primario w-full px-3 py-2">Subir / reemplazar imagen</button>
    </form>

    @if ($modelo->imagen_public_id)
        <form action="{{ $rutaQuitar }}" method="POST" class="mt-2" data-confirmar="¿Quitar la imagen actual?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-peligro w-full">Quitar imagen</button>
        </form>
    @endif
</div>
