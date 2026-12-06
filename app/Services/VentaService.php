<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Transaccion;
use Illuminate\Support\Facades\DB;

final class VentaService
{
    /**
     * @param  array<int, array{producto_id: int|string, cantidad: int|string}>  $items
     */
    public function registrar(
        ?int $clienteId,
        int $usuarioId,
        array $items,
        string $metodoPago,
        ?string $referencia = null,
        ?string $observacion = null
    ): int {
        $payload = array_map(
            static fn (array $item): array => [
                'producto_id' => (int) $item['producto_id'],
                'cantidad'    => (int) $item['cantidad'],
            ],
            array_values($items)
        );

        return Transaccion::run($usuarioId, static function () use (
            $clienteId,
            $usuarioId,
            $payload,
            $metodoPago,
            $referencia,
            $observacion
        ): int {
            $row = DB::selectOne(
                'SELECT starfit.fn_registrar_venta(?, ?, ?::jsonb, ?, ?, ?) AS id',
                [
                    $clienteId,
                    $usuarioId,
                    json_encode($payload, JSON_THROW_ON_ERROR),
                    $metodoPago,
                    $referencia,
                    $observacion,
                ]
            );

            return (int) $row->id;
        });
    }

    public function ajustarStock(int $productoId, int $cantidad, int $usuarioId, string $motivo): void
    {
        Transaccion::run($usuarioId, static function () use ($productoId, $cantidad, $usuarioId, $motivo): void {
            DB::statement(
                'SELECT starfit.fn_ajustar_stock(?, ?, ?, ?)',
                [$productoId, $cantidad, $usuarioId, $motivo]
            );
        });
    }
}