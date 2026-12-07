<?php

declare(strict_types=1);

use App\Services\AsistenciaService;
use App\Services\MembresiaService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(static function (MembresiaService $membresiaService): void {
    $membresiaService->actualizarVencidas();
})
    ->name('membresias:actualizar-estados')
    ->dailyAt('00:05')
    ->timezone('America/Guayaquil')
    ->withoutOverlapping();

Schedule::call(static function (AsistenciaService $asistenciaService): void {
    $asistenciaService->cerrarPendientes();
})
    ->name('asistencias:cerrar-pendientes')
    ->dailyAt('00:05')
    ->timezone('America/Guayaquil')
    ->withoutOverlapping();

Schedule::command('imagenes:limpiar')->hourly()->withoutOverlapping();