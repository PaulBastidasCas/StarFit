<?php

namespace App\Repositories\Contracts;

use App\DTOs\Planes\BeneficioDTO;
use App\DTOs\Planes\PlanDTO;
use App\Models\Beneficio;
use App\Models\Plan;
use Illuminate\Support\Collection;

interface PlanBeneficioRepositoryInterface
{
    public function listarPlanes(bool $soloActivos = false): Collection;
    public function guardarPlan(PlanDTO $dto, ?int $planId = null): Plan;
    public function listarBeneficios(): Collection;
    public function guardarBeneficio(BeneficioDTO $dto, ?int $beneficioId = null): Beneficio;
}