<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Rutina — {{ $rutina->nombre }}</title>
    {{-- DomPDF no carga Vite: el CSS vive en resources/css/pdf/rutina.css y se inserta aquí. --}}
    <style>{!! file_get_contents(resource_path('css/pdf/rutina.css')) !!}</style>
</head>
<body>
    @php $dias = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo']; @endphp

    <table class="header">
        <tr>
            <td><img class="logo" src="{{ public_path('img/logo-starfit-320.png') }}" alt="StarFit Exclusive Gym"></td>
            <td>
                <p class="title">{{ $rutina->nombre }}</p>
                <p class="meta">
                    {{ $rutina->cliente?->nombres }} {{ $rutina->cliente?->apellidos }} · Entrenador: {{ $rutina->entrenador?->nombre }}<br>
                    Desde el {{ \Illuminate\Support\Carbon::parse($rutina->semana_inicio)->format('d/m/Y') }} · {{ $rutina->duracion_semanas }} semanas
                    @if ($rutina->objetivo) · Objetivo: {{ $rutina->objetivo }} @endif
                </p>
            </td>
        </tr>
    </table>

    @foreach ($detallesPorDia as $dia => $items)
        <div class="day">
            <div class="day-title">{{ $dias[(int) $dia] ?? "Día {$dia}" }}</div>
            <table>
                <thead>
                    <tr>
                        <th class="col-numero">#</th>
                        <th class="col-ejercicio">Ejercicio</th>
                        <th class="col-series">Series</th>
                        <th class="col-reps">Reps</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $ej)
                        <tr>
                            <td>{{ $ej->orden }}</td>
                            <td>{{ $ej->ejercicio }}</td>
                            <td>{{ $ej->series }}</td>
                            <td>{{ $ej->repeticiones }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    <p class="pie">StarFit Exclusive Gym · Quinta San Rafaelos, Ibarra · Generado el {{ now()->format('d/m/Y') }}</p>
</body>
</html>
