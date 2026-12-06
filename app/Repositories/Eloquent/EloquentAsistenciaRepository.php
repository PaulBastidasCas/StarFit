<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Asistencia\RegistrarEntradaDTO;
use App\DTOs\Asistencia\RegistrarSalidaDTO;
use App\Repositories\Contracts\AsistenciaRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentAsistenciaRepository implements AsistenciaRepositoryInterface
{
    public function aforoActual(): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.fn_aforo_actual()'));
    }

    public function asistenciaHoy(): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.vw_asistencia_hoy ORDER BY entrada_en DESC'));
    }

    public function resumenDiario(?string $desde = null, ?string $hasta = null): Collection
    {
        $sql = 'SELECT * FROM starfit.vw_asistencia_diaria WHERE 1 = 1';
        $params = [];

        if ($desde !== null) {
            $sql .= ' AND fecha >= ?::date';
            $params[] = $desde;
        }
        if ($hasta !== null) {
            $sql .= ' AND fecha <= ?::date';
            $params[] = $hasta;
        }
        $sql .= ' ORDER BY fecha DESC, area ASC';

        return collect(DB::select($sql, $params));
    }

    public function registrarEntrada(RegistrarEntradaDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_registrar_entrada(?, ?, ?) AS id',
                [$dto->clienteId, $dto->usuarioId, $dto->area]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function registrarSalida(RegistrarSalidaDTO $dto): void
    {
        Transaccion::ejecutar(
            fn () => DB::statement(
                'SELECT starfit.fn_registrar_salida(?, ?)',
                [$dto->asistenciaId, $dto->usuarioId]
            ),
            $dto->usuarioId
        );
    }

    public function cerrarPendientes(): int
    {
        $row = DB::selectOne('SELECT starfit.fn_cerrar_asistencias_pendientes() AS total');
        return (int) $row->total;
    }
}