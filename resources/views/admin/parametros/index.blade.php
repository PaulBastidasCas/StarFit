@extends('layouts.app')

@section('titulo', 'Parámetros del sistema — StarFit')
@section('encabezado', 'Parámetros operativos')

@section('contenido')
    <div class="tarjeta-tabla">
        <div class="divide-y divide-linea-suave">
            @foreach ($parametros as $param)
                <form action="{{ route('admin.parametros.update', $param) }}" method="POST" class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                    @csrf
                    @method('PUT')

                    <div class="max-w-xl">
                        <p class="font-mono text-sm font-bold text-tiza">{{ $param->clave }}</p>
                        @if ($param->descripcion)
                            <p class="mt-0.5 text-xs text-tiza-2">{{ $param->descripcion }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="text" name="valor" required value="{{ $param->valor }}"
                               class="w-32 rounded-md border border-linea px-3.5 py-2 text-right text-sm font-semibold">
                        <button type="submit" class="btn-oscuro-sm">
                            Guardar
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
@endsection
