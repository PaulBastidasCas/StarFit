{{-- Logo StarFit Exclusive Gym (cromado sobre fondo transparente). Pensado para fondos oscuros. --}}
@props(['alto' => 'h-10'])

<img src="{{ asset('img/logo-starfit-320.webp') }}" alt="StarFit Exclusive Gym" width="320" height="165"
     {{ $attributes->merge(['class' => "{$alto} w-auto select-none"]) }}>
