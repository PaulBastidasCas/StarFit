{{--
    Iconos de línea propios (24×24, trazo de 1.6). Toman el color del texto (currentColor).
    Uso: <x-icono nombre="pesa" class="h-6 w-6" />
--}}
@props(['nombre'])

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'h-6 w-6']) }}>
    @switch($nombre)
        @case('pesa')
            <path d="M2.5 10v4M5.5 7v10M18.5 7v10M21.5 10v4M5.5 12h13" />
            @break
        @case('grupo')
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 20a5.5 5.5 0 0 1 11 0" />
            <circle cx="17" cy="9" r="2.3" />
            <path d="M15.8 14.3A4.6 4.6 0 0 1 21 18.8" />
            @break
        @case('piscina')
            <path d="M8 14V6a2 2 0 0 1 2-2M14 14V6a2 2 0 0 1 2-2M8 8h6M8 11.5h6" />
            <path d="M2 17.5c1.7 0 1.7-1.3 3.4-1.3s1.7 1.3 3.4 1.3 1.7-1.3 3.4-1.3 1.7 1.3 3.4 1.3 1.7-1.3 3.4-1.3 1.7 1.3 3 1.3" />
            <path d="M2 21c1.7 0 1.7-1.3 3.4-1.3S7.1 21 8.8 21s1.7-1.3 3.4-1.3 1.7 1.3 3.4 1.3 1.7-1.3 3.4-1.3S20.7 21 22 21" />
            @break
        @case('vapor')
            <path d="M7 20c-1.6-2 1.6-4 0-6s1.6-4 0-6M12 20c-1.6-2 1.6-4 0-6s1.6-4 0-6M17 20c-1.6-2 1.6-4 0-6s1.6-4 0-6" />
            @break
        @case('hidromasaje')
            <path d="M3 12h18v1.5A5.5 5.5 0 0 1 15.5 19h-7A5.5 5.5 0 0 1 3 13.5z" />
            <path d="M7 19l-1 2M17 19l1 2" />
            <circle cx="8" cy="7.5" r="1.1" />
            <circle cx="12" cy="5" r="1.4" />
            <circle cx="15.5" cy="8" r="1" />
            @break
        @case('locker')
            <rect x="4" y="3" width="16" height="18" rx="1.5" />
            <path d="M12 3v18M7 7h2M15 7h2M7 9.5h2M15 9.5h2M9.5 14v2M14.5 14v2" />
            @break
        @case('musica')
            <path d="M9 18V5.5l11-2V16" />
            <circle cx="6" cy="18" r="3" />
            <circle cx="17" cy="16" r="3" />
            @break
        @case('ubicacion')
            <path d="M12 21s-7-6.1-7-11a7 7 0 0 1 14 0c0 4.9-7 11-7 11z" />
            <circle cx="12" cy="10" r="2.5" />
            @break
        @case('reloj')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3.2 2" />
            @break
        @case('calendario')
            <rect x="3.5" y="5" width="17" height="15.5" rx="1.5" />
            <path d="M3.5 10h17M8 3v4M16 3v4" />
            @break
        @case('check')
            <path d="M5 12.5l4.2 4.2L19 7" />
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16" />
            @break
        @case('cerrar')
            <path d="M6 6l12 12M18 6L6 18" />
            @break
        @case('salir')
            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l-4-4 4-4M6 12h10" />
            @break
        @case('estrella')
            <path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6L3.4 9.3l6-.7z" />
            @break
    @endswitch
</svg>
