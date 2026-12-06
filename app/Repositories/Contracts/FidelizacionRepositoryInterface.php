<?php

namespace App\Repositories\Contracts;

use App\DTOs\Fidelizacion\AplicarCambioFechaNacimientoDTO;
use App\DTOs\Fidelizacion\PromocionDTO;
use App\DTOs\Fidelizacion\RevisarCambioFechaNacimientoDTO;
use App\DTOs\Fidelizacion\RutinaDTO;
use App\DTOs\Fidelizacion\SolicitarCambioFechaNacimientoDTO;
use App\Models\Promocion;
use App\Models\Rutina;
use Illuminate\Support\Collection;

interface FidelizacionRepositoryInterface
{
    public function listarRutinas(?int $clienteId = null): Collection;
    public function obtenerRutina(int $rutinaId): Rutina;
    public function guardarRutina(RutinaDTO $dto, ?int $rutinaId = null): Rutina;
    public function eliminarRutina(int $rutinaId, int $usuarioId): void;

    public function listarPromociones(bool $soloVigentes = false): Collection;
    public function guardarPromocion(PromocionDTO $dto, ?int $promocionId = null): Promocion;

    public function listarSolicitudesFechaNacimiento(?string $estado = null): Collection;
    public function solicitarCambioFechaNacimiento(SolicitarCambioFechaNacimientoDTO $dto): int;
    public function revisarCambioFechaNacimiento(RevisarCambioFechaNacimientoDTO $dto): void;
    public function aplicarCambioFechaNacimiento(AplicarCambioFechaNacimientoDTO $dto): string;

    public function listarParametros(): Collection;
    public function actualizarParametro(string $clave, float $valor, int $adminId): void;
}