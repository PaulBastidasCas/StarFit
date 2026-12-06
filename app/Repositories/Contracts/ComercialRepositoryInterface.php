<?php

namespace App\Repositories\Contracts;

use App\DTOs\Comercial\AjustarStockDTO;
use App\DTOs\Comercial\ProductoDTO;
use App\DTOs\Comercial\RegistrarVentaDTO;
use App\Models\Producto;
use Illuminate\Support\Collection;

interface ComercialRepositoryInterface
{
    public function listarProductos(bool $soloActivos = false): Collection;
    public function productosReposicion(): Collection;
    public function guardarProducto(ProductoDTO $dto, ?int $productoId = null): Producto;
    public function ajustarStock(AjustarStockDTO $dto): int;
    public function kardexProducto(int $productoId): Collection;
    public function registrarVenta(RegistrarVentaDTO $dto): int;
    public function listarVentas(?string $fecha = null): Collection;
}