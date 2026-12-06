<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Fidelizacion\AplicarCambioFechaNacimientoDTO;
use App\DTOs\Fidelizacion\PromocionDTO;
use App\DTOs\Fidelizacion\RevisarCambioFechaNacimientoDTO;
use App\DTOs\Fidelizacion\RutinaDTO;
use App\DTOs\Fidelizacion\SolicitarCambioFechaNacimientoDTO;
use App\Models\Parametro;
use App\Models\Promocion;
use App\Models\Rutina;
use App\Models\SolicitudFechaNacimiento;
use App\Repositories\Contracts\FidelizacionRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentFidelizacionRepository implements FidelizacionRepositoryInterface
{
    public function listarRutinas(?int $clienteId = null): Collection
    {
        $sql = 'SELECT * FROM starfit.vw_rutinas';
        $params = [];

        if ($clienteId !== null) {
            $sql .= ' WHERE cliente_id = ?';
            $params[] = $clienteId;
        }
        $sql .= ' ORDER BY semana_inicio DESC, rutina_id DESC';

        return collect(DB::select($sql, $params));
    }

    public function obtenerRutina(int $rutinaId): Rutina
    {
        return Rutina::with(['cliente', 'entrenador', 'detalles'])->findOrFail($rutinaId);
    }

    public function guardarRutina(RutinaDTO $dto, ?int $rutinaId = null): Rutina
    {
        return Transaccion::ejecutar(function () use ($dto, $rutinaId) {
            if ($rutinaId !== null) {
                $rutina = Rutina::findOrFail($rutinaId);
                $rutina->update([
                    'usuario_id' => $dto->usuarioId,
                    'nombre' => $dto->nombre,
                    'objetivo' => $dto->objetivo,
                    'semana_inicio' => $dto->semanaInicio,
                    'duracion_semanas' => $dto->duracionSemanas,
                ]);
                $rutina->detalles()->delete();
            } else {
                $rutina = Rutina::create([
                    'cliente_id' => $dto->clienteId,
                    'usuario_id' => $dto->usuarioId,
                    'nombre' => $dto->nombre,
                    'objetivo' => $dto->objetivo,
                    'semana_inicio' => $dto->semanaInicio,
                    'duracion_semanas' => $dto->duracionSemanas,
                ]);
            }

            if ($dto->detalles !== []) {
                $rutina->detalles()->createMany($dto->detalles);
            }

            return $rutina->fresh(['cliente', 'entrenador', 'detalles']);
        }, $dto->usuarioId);
    }

    public function eliminarRutina(int $rutinaId, int $usuarioId): void
    {
        Transaccion::ejecutar(
            fn () => Rutina::findOrFail($rutinaId)->delete(),
            $usuarioId
        );
    }

    public function listarPromociones(bool $soloVigentes = false): Collection
    {
        if ($soloVigentes) {
            return collect(DB::select('SELECT * FROM starfit.vw_promociones_vigentes ORDER BY fecha_fin ASC'));
        }

        return Promocion::with('plan')->orderByDesc('fecha_inicio')->get();
    }

    public function guardarPromocion(PromocionDTO $dto, ?int $promocionId = null): Promocion
    {
        return Transaccion::ejecutar(function () use ($dto, $promocionId) {
            $datos = [
                'plan_id' => $dto->planId,
                'titulo' => $dto->titulo,
                'descripcion' => $dto->descripcion,
                'condiciones' => $dto->condiciones,
                'fecha_inicio' => $dto->fechaInicio,
                'fecha_fin' => $dto->fechaFin,
                'descuento_pct' => $dto->descuentoPct,
                'activa' => $dto->activa,
            ];

            return $promocionId
                ? tap(Promocion::findOrFail($promocionId))->update($datos)->fresh('plan')
                : Promocion::create($datos)->load('plan');
        }, $dto->adminId);
    }

    public function listarSolicitudesFechaNacimiento(?string $estado = null): Collection
    {
        return SolicitudFechaNacimiento::with(['cliente', 'solicitadaPor', 'revisadaPor', 'aplicadaPor'])
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->orderByDesc('created_at')
            ->get();
    }

    public function solicitarCambioFechaNacimiento(SolicitarCambioFechaNacimientoDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_solicitar_cambio_fecha_nacimiento(?, ?, ?::date, ?) AS id',
                [$dto->clienteId, $dto->usuarioId, $dto->fechaNueva, $dto->motivo]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function revisarCambioFechaNacimiento(RevisarCambioFechaNacimientoDTO $dto): void
    {
        Transaccion::ejecutar(
            fn () => DB::statement(
                'SELECT starfit.fn_revisar_cambio_fecha_nacimiento(?, ?, ?, ?, ?)',
                [$dto->solicitudId, $dto->adminId, $dto->aprobar, $dto->observacion, $dto->exonerar]
            ),
            $dto->adminId
        );
    }

    public function aplicarCambioFechaNacimiento(AplicarCambioFechaNacimientoDTO $dto): string
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_aplicar_cambio_fecha_nacimiento(?, ?, ?, ?)::text AS fecha_nueva',
                [$dto->solicitudId, $dto->usuarioId, $dto->metodoPago, $dto->referencia]
            );

            return (string) $row->fecha_nueva;
        }, $dto->usuarioId);
    }

    public function listarParametros(): Collection
    {
        return Parametro::orderBy('clave')->get();
    }

    public function actualizarParametro(string $clave, float $valor, int $adminId): void
    {
        Transaccion::ejecutar(function () use ($clave, $valor) {
            $parametro = Parametro::findOrFail($clave);
            $parametro->update(['valor' => $valor]);
        }, $adminId);
    }
}