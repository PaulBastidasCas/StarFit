<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ImagenPorEliminar;
use App\Support\Transaccion;
use Cloudinary\Cloudinary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ImagenService
{
    private const TABLAS_PERMITIDAS = ['productos', 'planes', 'promociones'];

    private Cloudinary $cloudinary;

    public function __construct(?Cloudinary $cloudinary = null)
    {
        $this->cloudinary = $cloudinary ?? new Cloudinary(config('imagenes.cloudinary_url'));
    }

    /**
     * @return array{public_id: string, url: string}
     */
    public function subir(UploadedFile $archivo, string $carpeta): array
    {
        $raiz = trim((string) config('imagenes.carpeta', 'starfit'), '/');
        $uuid = Str::uuid()->toString();

        $resultado = $this->cloudinary->uploadApi()->upload($archivo->getRealPath(), [
            'folder'        => "{$raiz}/{$carpeta}",
            'public_id'     => $uuid,
            'resource_type' => 'image',
            'overwrite'     => false,
        ]);

        return [
            'public_id' => $resultado['public_id'],
            'url'       => $resultado['secure_url'],
        ];
    }

    public function reemplazar(Model $modelo, UploadedFile $archivo, ?int $usuarioId = null): void
    {
        $tabla = $this->validarModelo($modelo);
        $anterior = $modelo->getAttribute('imagen_public_id');
        $anteriorPublicId = is_string($anterior) && $anterior !== '' ? $anterior : null;

        $subida = $this->subir($archivo, $tabla);

        try {
            Transaccion::run($usuarioId, static function () use ($modelo, $subida): void {
                $modelo->forceFill([
                    'imagen_public_id' => $subida['public_id'],
                    'imagen_url'       => $subida['url'],
                ])->save();
            });
        } catch (Throwable $e) {
            $this->destruirSilencioso($subida['public_id']);
            throw $e;
        }

        if ($anteriorPublicId !== null) {
            $this->intentarBorrarEncolada($anteriorPublicId);
        }
    }

    public function quitar(Model $modelo, ?int $usuarioId = null): void
    {
        $this->validarModelo($modelo);
        $anterior = $modelo->getAttribute('imagen_public_id');
        $anteriorPublicId = is_string($anterior) && $anterior !== '' ? $anterior : null;

        if ($anteriorPublicId === null) {
            return;
        }

        Transaccion::run($usuarioId, static function () use ($modelo): void {
            $modelo->forceFill([
                'imagen_public_id' => null,
                'imagen_url'       => null,
            ])->save();
        });

        $this->intentarBorrarEncolada($anteriorPublicId);
    }

    /**
     * @return array{eliminadas: int, fallidas: int}
     */
    public function borrarPendientes(int $limite = 50): array
    {
        $eliminadas = 0;
        $fallidas = 0;
        $procesados = [];

        for ($i = 0; $i < $limite; $i++) {
            $procesado = DB::transaction(function () use (&$eliminadas, &$fallidas, &$procesados): bool {
                $item = ImagenPorEliminar::pendientes()
                    ->when($procesados !== [], static fn ($q) => $q->whereNotIn('id', $procesados))
                    ->orderBy('encolada_en')
                    ->lock('FOR UPDATE SKIP LOCKED')
                    ->first();

                if (! $item) {
                    return false;
                }

                $procesados[] = $item->id;

                try {
                    $this->destruirEnCloudinary($item->public_id);
                    $item->update(['eliminada_en' => now(), 'ultimo_error' => null]);
                    $eliminadas++;
                } catch (Throwable $e) {
                    $intentos = $item->intentos + 1;
                    $error = Str::limit($e->getMessage(), 500, '');

                    $item->update([
                        'intentos'     => $intentos,
                        'ultimo_error' => $error,
                    ]);

                    if ($intentos >= 10) {
                        Log::error("Imagen {$item->public_id} superó los 10 intentos de borrado en Cloudinary: {$error}");
                    }

                    $fallidas++;
                }

                return true;
            });

            if (! $procesado) {
                break;
            }
        }

        return ['eliminadas' => $eliminadas, 'fallidas' => $fallidas];
    }

    private function intentarBorrarEncolada(string $publicId): void
    {
        try {
            $this->destruirEnCloudinary($publicId);

            ImagenPorEliminar::whereNull('eliminada_en')
                ->where('public_id', $publicId)
                ->update(['eliminada_en' => now(), 'ultimo_error' => null]);
        } catch (Throwable $e) {
            Log::warning("No se pudo borrar de inmediato {$publicId} en Cloudinary; queda en cola: {$e->getMessage()}");
        }
    }

    private function destruirEnCloudinary(string $publicId): void
    {
        $res = $this->cloudinary->uploadApi()->destroy($publicId, [
            'resource_type' => 'image',
            'invalidate'    => true,
        ]);

        $estado = $res['result'] ?? null;

        if (! in_array($estado, ['ok', 'not found'], true)) {
            throw new RuntimeException("Respuesta inesperada de Cloudinary al borrar {$publicId}: " . json_encode($res));
        }
    }

    private function destruirSilencioso(string $publicId): void
    {
        try {
            $this->destruirEnCloudinary($publicId);
        } catch (Throwable $e) {
            Log::warning("Fallo borrado compensatorio de {$publicId}: {$e->getMessage()}");
        }
    }

    private function validarModelo(Model $modelo): string
    {
        $tabla = $modelo->getTable();

        if (! in_array($tabla, self::TABLAS_PERMITIDAS, true)) {
            throw new InvalidArgumentException("La tabla '{$tabla}' no soporta gestión de imágenes.");
        }

        return $tabla;
    }
}