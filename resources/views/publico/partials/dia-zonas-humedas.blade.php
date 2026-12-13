{{-- Nombre en plural del día de zonas húmedas gratis (parámetro dia_zonas_humedas: 1 = lunes … 7 = domingo). --}}
@php
    $diasPlural = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábados', 7 => 'domingos'];
@endphp
{{ $diasPlural[$diaZonasHumedas] ?? 'miércoles' }}
