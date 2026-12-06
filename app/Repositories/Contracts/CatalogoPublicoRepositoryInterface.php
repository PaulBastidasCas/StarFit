<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface CatalogoPublicoRepositoryInterface
{
    public function planesActivosConBeneficios(): Collection;
    public function promocionesVigentes(): Collection;
    public function diaZonasHumedas(): int;
}