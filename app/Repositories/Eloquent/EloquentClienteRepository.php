<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Clientes\ClienteDTO;
use App\Models\Cliente;
use App\Repositories\Contracts\ClienteRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentClienteRepository implements ClienteRepositoryInterface
{
    public function buscar(?string $texto = null, ?string $semaforo = null, int $limite = 25, int $offset = 0): Collection
    {
        return collect(DB::select(
            'SELECT * FROM starfit.fn_buscar_clientes(?, ?, ?, ?)',
            [$texto, $semaforo, $limite, $offset]
        ));
    }

    public function obtenerEstado(int $clienteId): ?object
    {
        return DB::selectOne(
            'SELECT * FROM starfit.vw_clientes_estado WHERE cliente_id = ?',
            [$clienteId]
        );
    }

    public function crearEnRecepcion(ClienteDTO $dto, int $usuarioId): Cliente
    {
        return Transaccion::ejecutar(fn () => Cliente::create([
            'nombres' => $dto->nombres,
            'apellidos' => $dto->apellidos,
            'fecha_nacimiento' => $dto->fechaNacimiento,
            'telefono' => $dto->telefono,
            'correo' => mb_strtolower(trim($dto->correo)),
            'activo' => $dto->activo,
        ]), $usuarioId);
    }

    public function actualizar(int $clienteId, ClienteDTO $dto, int $usuarioId): Cliente
    {
        return Transaccion::ejecutar(function () use ($clienteId, $dto) {
            $cliente = Cliente::findOrFail($clienteId);
            $cliente->update([
                'nombres' => $dto->nombres,
                'apellidos' => $dto->apellidos,
                'telefono' => $dto->telefono,
                'correo' => mb_strtolower(trim($dto->correo)),
                'activo' => $dto->activo,
            ]);

            return $cliente->fresh();
        }, $usuarioId);
    }

    public function verificarFechaNacimiento(int $clienteId, int $usuarioId): void
    {
        Transaccion::ejecutar(
            fn () => DB::statement('SELECT starfit.fn_verificar_fecha_nacimiento(?, ?)', [$clienteId, $usuarioId]),
            $usuarioId
        );
    }

    public function cumpleanosMes(): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.vw_cumpleanos_mes ORDER BY dia ASC, nombre_completo ASC'));
    }

    public function alertasVencimiento(): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.vw_alertas_vencimiento ORDER BY fecha_fin ASC'));
    }
}