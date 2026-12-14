@extends('layouts.app')

@section('titulo', 'Usuarios y roles — StarFit')
@section('encabezado', 'Gestión de usuarios')

@section('contenido')
    <div class="space-y-5">
        <div class="flex flex-col justify-between gap-3 rounded-lg border border-linea bg-panel p-5 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('admin.usuarios.index') }}" class="flex flex-1 flex-wrap gap-2">
                <input type="search" name="q" value="{{ $busqueda }}" aria-label="Buscar por nombre o correo" placeholder="Buscar por nombre o correo..."
                       class="min-w-60 flex-1 rounded-md border border-linea px-3.5 py-2 text-sm">
                <select name="rol_id" aria-label="Filtrar" class="rounded-md border border-linea px-3 py-2 text-sm capitalize" data-enviar-al-cambiar>
                    <option value="">Todos los roles</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected((string) $rolId === (string) $rol->id)>{{ $rol->nombre }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-oscuro-sm">Filtrar</button>
            </form>

            <a href="{{ route('admin.usuarios.create') }}" class="btn-primario px-4 py-2.5 text-center text-xs">
                + Nuevo usuario
            </a>
        </div>

        <div class="tarjeta-tabla">
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="tabla-cabecera">
                        <tr>
                            <th class="px-5 py-3">Nombre</th>
                            <th class="px-5 py-3">Correo</th>
                            <th class="px-5 py-3">Rol</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-linea-suave">
                        @forelse ($usuarios as $u)
                            <tr>
                                <td class="px-5 py-3.5 font-semibold text-tiza">{{ $u->nombre }}</td>
                                <td class="px-5 py-3.5 text-tiza-2">{{ $u->email }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-md bg-panel-2 px-2.5 py-0.5 text-xs font-semibold text-tiza capitalize">
                                        {{ $u->rol?->nombre }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $u->activo ? 'bg-exito/15 text-cromo' : 'bg-peligro/15 text-peligro' }}">
                                        {{ $u->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right text-xs space-x-3">
                                    <a href="{{ route('admin.usuarios.edit', $u) }}" class="enlace">Editar</a>
                                    @if ($u->id !== auth()->id())
                                        <form action="{{ route('admin.usuarios.estado', $u) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="cursor-pointer font-semibold {{ $u->activo ? 'text-peligro' : 'text-tiza-2' }} hover:underline">
                                                {{ $u->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="tabla-vacia">No se encontraron usuarios.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paginacion">{{ $usuarios->links() }}</div>
        </div>
    </div>
@endsection
