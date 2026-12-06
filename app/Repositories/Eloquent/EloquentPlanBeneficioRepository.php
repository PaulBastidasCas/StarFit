<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Planes\BeneficioDTO;
use App\DTOs\Planes\PlanDTO;
use App\Models\Beneficio;
use App\Models\Plan;
use App\Repositories\Contracts\PlanBeneficioRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;

final class EloquentPlanBeneficioRepository implements PlanBeneficioRepositoryInterface
{
    public function listarPlanes(bool $soloActivos = false): Collection
    {
        return Plan::with('beneficios')
            ->when($soloActivos, fn ($q) => $q->where('activo', true))
            ->orderBy('precio')
            ->get();
    }

    public function guardarPlan(PlanDTO $dto, ?int $planId = null): Plan
    {
        return Transaccion::ejecutar(function () use ($dto, $planId) {
            $datos = [
                'nombre' => $dto->nombre,
                'duracion_dias' => $dto->duracionDias,
                'precio' => $dto->precio,
                'descripcion' => $dto->descripcion,
                'activo' => $dto->activo,
            ];

            $plan = $planId ? tap(Plan::findOrFail($planId))->update($datos) : Plan::create($datos);

            $sync = [];
            foreach ($dto->beneficios as $item) {
                $sync[$item['beneficio_id']] = ['detalle' => $item['detalle'] ?? null];
            }
            $plan->beneficios()->sync($sync);

            return $plan->fresh('beneficios');
        }, $dto->adminId);
    }

    public function listarBeneficios(): Collection
    {
        return Beneficio::orderBy('nombre')->get();
    }

    public function guardarBeneficio(BeneficioDTO $dto, ?int $beneficioId = null): Beneficio
    {
        return Transaccion::ejecutar(function () use ($dto, $beneficioId) {
            $datos = [
                'nombre' => $dto->nombre,
                'descripcion' => $dto->descripcion,
                'es_zona_humeda' => $dto->esZonaHumeda,
            ];

            return $beneficioId
                ? tap(Beneficio::findOrFail($beneficioId))->update($datos)->fresh()
                : Beneficio::create($datos);
        }, $dto->adminId);
    }
}