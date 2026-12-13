{{-- Paginación con el estilo del sistema (reemplaza la vista por defecto de Laravel). --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <p class="text-cemento">
            Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-8 items-center rounded border border-linea-suave px-3 text-cemento" aria-disabled="true">Anterior</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-8 items-center rounded border border-linea px-3 text-tiza-2 hover:border-cromo-oscuro hover:text-tiza">Anterior</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="inline-flex h-8 items-center px-2 text-cemento">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-8 min-w-8 items-center justify-center rounded bg-metal px-2 font-bold">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded border border-linea px-2 text-tiza-2 hover:border-cromo-oscuro hover:text-tiza" aria-label="Página {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-8 items-center rounded border border-linea px-3 text-tiza-2 hover:border-cromo-oscuro hover:text-tiza">Siguiente</a>
                @else
                    <span class="inline-flex h-8 items-center rounded border border-linea-suave px-3 text-cemento" aria-disabled="true">Siguiente</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
