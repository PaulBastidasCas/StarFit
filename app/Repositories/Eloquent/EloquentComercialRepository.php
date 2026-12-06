<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Comercial\AjustarStockDTO;
use App\DTOs\Comercial\ProductoDTO;
use App\DTOs\Comercial\RegistrarVentaDTO;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use App\Repositories\Contracts\ComercialRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentComercialRepository implements ComercialRepositoryInterface
{
    public function listarProductos(bool $soloActivos = false): Collection
    {
        $sql = 'SELECT * FROM starfit.vw_productos_stock';
        if ($soloActivos) {
            $sql .= ' WHERE activo = true';
        }
        $sql .= ' ORDER BY nombre ASC';

        return collect(DB::select($sql));
    }

    public function productosReposicion(): Collection
    {
        return collect(DB::select(
            'SELECT * FROM starfit.vw_productos_stock WHERE activo = true AND requiere_reposicion = true ORDER BY stock ASC, nombre ASC'
        ));
    }

    public function guardarProducto(ProductoDTO $dto, ?int $productoId = null): Producto
    {
        return Transaccion::ejecutar(function () use ($dto, $productoId) {
            if ($productoId !== null) {
                $producto = Producto::findOrFail($productoId);
                $producto->update([
                    'nombre' => $dto->nombre,
                    'precio' => $dto->precio,
                    'stock_minimo' => $dto->stockMinimo,
                    'activo' => $dto->activo,
                ]);

                return $producto->fresh();
            }

            return Producto::create([
                'nombre' => $dto->nombre,
                'precio' => $dto->precio,
                'stock' => $dto->stockInicial,
                'stock_minimo' => $dto->stockMinimo,
                'activo' => $dto->activo,
            ]);
        }, $dto->usuarioId);
    }

    public function ajustarStock(AjustarStockDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_ajustar_stock(?, ?, ?, ?) AS stock',
                [$dto->productoId, $dto->cantidad, $dto->usuarioId, $dto->motivo]
            );

            return (int) $row->stock;
        }, $dto->usuarioId);
    }

    public function kardexProducto(int $productoId): Collection
    {
        return MovimientoInventario::with('usuario')
            ->where('producto_id', $productoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function registrarVenta(RegistrarVentaDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_registrar_venta(?, ?, ?::jsonb, ?, ?) AS id',
                [
                    $dto->usuarioId,
                    $dto->metodoPago,
                    json_encode($dto->items, JSON_THROW_ON_ERROR),
                    $dto->clienteId,
                    $dto->referencia,
                ]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function listarVentas(?string $fecha = null): Collection
    {
        return Venta::with(['cliente', 'usuario', 'detalles.producto'])
            ->when($fecha, fn ($q) => $q->whereRaw('starfit.fn_fecha_local(fecha) = ?::date', [$fecha]))
            ->orderByDesc('fecha')
            ->get();
    }
}