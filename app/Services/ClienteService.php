<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ClienteService
{
    /**
     * @return array<int, object>
     */
    public function buscar(string $termino, int $limite = 20): array
    {
        return DB::select(
            // Firma: fn_buscar_clientes(texto, semaforo, limite, offset)
            'SELECT * FROM starfit.fn_buscar_clientes(?, NULL, ?, 0)',
            [trim($termino), $limite]
        );
    }
}