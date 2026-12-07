<?php

namespace App\Console\Commands;

use App\Services\ImagenService;
use Illuminate\Console\Command;

class LimpiarImagenes extends Command
{
    protected $signature = 'imagenes:limpiar';

    protected $description = 'Elimina en Cloudinary las imágenes reemplazadas o quitadas pendientes en la cola.';

    public function handle(ImagenService $imagenes): int
    {
        $res = $imagenes->borrarPendientes(50);
        $this->info("Imágenes eliminadas: {$res['eliminadas']}. Fallidas: {$res['fallidas']}.");

        return self::SUCCESS;
    }
}