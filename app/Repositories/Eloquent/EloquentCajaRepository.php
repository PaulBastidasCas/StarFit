<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Caja\AbrirTurnoDTO;
use App\DTOs\Caja\CerrarTurnoDTO;
use App\DTOs\Caja\RevisarTurnoDTO;
use App\Repositories\Contracts\CajaRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentCajaRepository implements CajaRepositoryInterface
{
    public function turnoAbierto(): ?object
    {
        return DB::selectOne("SELECT * FROM starfit.vw_turnos_caja WHERE estado = 'abierto' LIMIT 1");
    }

    public function listarTurnos(?string $estado = null, int $limite = 30): Collection
    {
        $sql = 'SELECT * FROM starfit.vw_turnos_caja';
        $params = [];

        if ($estado !== null) {
            $sql .= ' WHERE estado = ?';
            $params[] = $estado;
        }
        $sql .= ' ORDER BY abierto_en DESC LIMIT ?';
        $params[] = $limite;

        return collect(DB::select($sql, $params));
    }

    public function resumenTurno(int $turnoId): object
    {
        return DB::selectOne('SELECT * FROM starfit.fn_resumen_turno(?)', [$turnoId]);
    }

    public function abrirTurno(AbrirTurnoDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_abrir_turno(?, ?) AS id',
                [$dto->usuarioId, $dto->fondoInicial]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function cerrarTurno(CerrarTurnoDTO $dto): float
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_cerrar_turno(?, ?, ?, ?) AS diferencia',
                [$dto->turnoId, $dto->usuarioId, $dto->efectivoContado, $dto->observacion]
            );

            return (float) $row->diferencia;
        }, $dto->usuarioId);
    }

    public function revisarTurno(RevisarTurnoDTO $dto): void
    {
        Transaccion::ejecutar(
            fn () => DB::statement(
                'SELECT starfit.fn_revisar_turno(?, ?, ?)',
                [$dto->turnoId, $dto->adminId, $dto->observacion]
            ),
            $dto->adminId
        );
    }

    public function movimientosDelDia(?string $fecha = null): Collection
    {
        return collect(DB::select(
            'SELECT * FROM starfit.vw_movimientos_caja WHERE fecha = coalesce(?::date, starfit.fn_hoy()) ORDER BY fecha_hora DESC',
            [$fecha]
        ));
    }

    public function cierreDiario(?string $fecha = null): object
    {
        return DB::selectOne('SELECT * FROM starfit.fn_cierre_caja(?::date)', [$fecha]);
    }

    public function historicoCierres(int $limite = 30): Collection
    {
        return collect(DB::select(
            'SELECT * FROM starfit.vw_cierre_caja_diario ORDER BY fecha DESC LIMIT ?',
            [$limite]
        ));
    }
}