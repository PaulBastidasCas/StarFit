{{-- Mensajes de la sesión y errores de validación. Estilos: resources/css/componentes/alertas.css --}}
@php
    $mensajes = array_filter([
        'exito' => session('exito'),
        'error' => session('error'),
        'aviso' => session('aviso') ?? session('status'),
    ]);
    $iconos = ['exito' => '✓', 'error' => '!', 'aviso' => 'i'];
@endphp

@foreach ($mensajes as $tipo => $mensaje)
    <div role="alert" class="alerta alerta-{{ $tipo }}">
        <div class="flex items-center gap-2.5">
            <span class="alerta-icono" aria-hidden="true">{{ $iconos[$tipo] }}</span>
            <p class="font-medium">{{ $mensaje }}</p>
        </div>
        <button type="button" data-cerrar-alerta class="alerta-cerrar" aria-label="Cerrar mensaje">✕</button>
    </div>
@endforeach

@if ($errors->any())
    <div role="alert" class="alerta alerta-error block">
        <p class="font-semibold">Revisa los siguientes campos antes de continuar:</p>
        <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-peligro">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
