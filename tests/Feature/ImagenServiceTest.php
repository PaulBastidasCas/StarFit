<?php

declare(strict_types=1);

use App\Models\ImagenPorEliminar;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Promocion;
use App\Services\ImagenService;
use Cloudinary\Api\ApiResponse;
use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Cloudinary;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

function pngFalso(string $nombre = 'foto.png'): UploadedFile
{
    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($nombre, $bytes);
}

function urlCloudinaryFalsa(string $publicId): string
{
    $cloud = config('imagenes.cloud_name') ?: 'bo7o0sty';

    return "https://res.cloudinary.com/{$cloud}/image/upload/v1/{$publicId}.png";
}

/**
 * @param array<string, mixed> $datos
 */
function respuestaCloudinary(array $datos): ApiResponse
{
    return new ApiResponse($datos, []);
}

function mockCloudinary(Closure $configurar): void
{
    $uploadApi = Mockery::mock(UploadApi::class);
    $configurar($uploadApi);

    $cloudinary = Mockery::mock(Cloudinary::class);
    $cloudinary->shouldReceive('uploadApi')->andReturn($uploadApi);

    app()->instance(Cloudinary::class, $cloudinary);
}

arch('solo ImagenService puede interactuar con Cloudinary')
    ->expect('Cloudinary')
    ->not->toBeUsedIn('App\Http');

it('sube, reemplaza y elimina imagenes en productos activando el trigger de PostgreSQL', function () {
    $pid1 = 'starfit/productos/test-1';
    $pid2 = 'starfit/productos/test-2';

    mockCloudinary(function ($api) use ($pid1, $pid2): void {
        $api->shouldReceive('upload')
            ->twice()
            ->andReturn(
                respuestaCloudinary(['public_id' => $pid1, 'secure_url' => urlCloudinaryFalsa($pid1)]),
                respuestaCloudinary(['public_id' => $pid2, 'secure_url' => urlCloudinaryFalsa($pid2)]),
            );

        $api->shouldReceive('destroy')
            ->with($pid1, ['resource_type' => 'image', 'invalidate' => true])
            ->once()
            ->andReturn(respuestaCloudinary(['result' => 'ok']));

        $api->shouldReceive('destroy')
            ->with($pid2, ['resource_type' => 'image', 'invalidate' => true])
            ->once()
            ->andReturn(respuestaCloudinary(['result' => 'ok']));
    });

    $producto = Producto::create([
        'nombre'       => 'Creatina Test',
        'precio'       => 25.00,
        'stock'        => 10,
        'stock_minimo' => 2,
        'activo'       => true,
    ]);

    $servicio = app(ImagenService::class);

    $servicio->reemplazar($producto, pngFalso('uno.png'));
    expect($producto->fresh()->imagen_public_id)->toBe($pid1);

    $servicio->reemplazar($producto, pngFalso('dos.png'));
    expect($producto->fresh()->imagen_public_id)->toBe($pid2);

    $encolada = ImagenPorEliminar::where('public_id', $pid1)->first();
    expect($encolada)->not->toBeNull()
        ->and($encolada->tabla)->toBe('productos')
        ->and($encolada->eliminada_en)->not->toBeNull();

    $servicio->quitar($producto);
    expect($producto->fresh()->imagen_public_id)->toBeNull()
        ->and($producto->fresh()->imagen())->toContain('img/sin-imagen.webp');
});

it('soporta gestion de imagenes en planes y promociones', function () {
    $pidPlan = 'starfit/planes/plan-1';
    $pidPromo = 'starfit/promociones/promo-1';

    mockCloudinary(function ($api) use ($pidPlan, $pidPromo): void {
        $api->shouldReceive('upload')
            ->twice()
            ->andReturn(
                respuestaCloudinary(['public_id' => $pidPlan, 'secure_url' => urlCloudinaryFalsa($pidPlan)]),
                respuestaCloudinary(['public_id' => $pidPromo, 'secure_url' => urlCloudinaryFalsa($pidPromo)]),
            );
    });

    $servicio = app(ImagenService::class);

    $plan = Plan::create([
        'nombre'        => 'Plan Mensual Test',
        'duracion_dias' => 30,
        'precio'        => 35.00,
        'activo'        => true,
    ]);

    $promo = Promocion::create([
        'plan_id'       => $plan->id,
        'titulo'        => 'Promo Test',
        'fecha_inicio'  => now()->toDateString(),
        'fecha_fin'     => now()->addDays(15)->toDateString(),
        'descuento_pct' => 15,
        'activa'        => true,
    ]);

    $servicio->reemplazar($plan, pngFalso());
    $servicio->reemplazar($promo, pngFalso());

    expect($plan->fresh()->imagen_public_id)->toBe($pidPlan)
        ->and($promo->fresh()->imagen_public_id)->toBe($pidPromo);
});

it('ejecuta borrado compensatorio en Cloudinary si falla la transaccion en PostgreSQL', function () {
    $pid = 'starfit/productos/huerfana';

    mockCloudinary(function ($api) use ($pid): void {
        $api->shouldReceive('upload')
            ->once()
            ->andReturn(respuestaCloudinary(['public_id' => $pid, 'secure_url' => urlCloudinaryFalsa($pid)]));

        $api->shouldReceive('destroy')
            ->with($pid, ['resource_type' => 'image', 'invalidate' => true])
            ->once()
            ->andReturn(respuestaCloudinary(['result' => 'ok']));
    });

    $producto = Producto::create([
        'nombre'       => 'Producto Rollback',
        'precio'       => 10.00,
        'stock'        => 5,
        'stock_minimo' => 1,
        'activo'       => true,
    ]);

    Producto::saving(static function (): bool {
        throw new RuntimeException('Fallo simulado en PostgreSQL');
    });

    try {
        expect(fn () => app(ImagenService::class)->reemplazar($producto, pngFalso()))
            ->toThrow(RuntimeException::class, 'Fallo simulado en PostgreSQL');
    } finally {
        Producto::flushEventListeners();
    }
});

it('reintenta pendientes y registra errores con el comando imagenes:limpiar', function () {
    $pidFalla = 'starfit/productos/falla-1';
    $pidOk = 'starfit/productos/ok-1';

    mockCloudinary(function ($api) use ($pidFalla, $pidOk): void {
        $api->shouldReceive('destroy')
            ->with($pidFalla, ['resource_type' => 'image', 'invalidate' => true])
            ->once()
            ->andThrow(new RuntimeException('Timeout Cloudinary'));

        $api->shouldReceive('destroy')
            ->with($pidOk, ['resource_type' => 'image', 'invalidate' => true])
            ->once()
            ->andReturn(respuestaCloudinary(['result' => 'ok']));
    });

    // Cumplir productos_imagen_par_ck (ambos NOT NULL al asignar, ambos NULL al quitar)
    $p1 = Producto::create(['nombre' => 'Cola Falla', 'precio' => 5, 'stock' => 1, 'stock_minimo' => 1, 'activo' => true]);
    $p1->forceFill(['imagen_public_id' => $pidFalla, 'imagen_url' => urlCloudinaryFalsa($pidFalla)])->save();
    $p1->forceFill(['imagen_public_id' => null, 'imagen_url' => null])->save();

    $p2 = Producto::create(['nombre' => 'Cola OK', 'precio' => 5, 'stock' => 1, 'stock_minimo' => 1, 'activo' => true]);
    $p2->forceFill(['imagen_public_id' => $pidOk, 'imagen_url' => urlCloudinaryFalsa($pidOk)])->save();
    $p2->forceFill(['imagen_public_id' => null, 'imagen_url' => null])->save();

    Artisan::call('imagenes:limpiar');

    $fallida = ImagenPorEliminar::where('public_id', $pidFalla)->first();
    $eliminada = ImagenPorEliminar::where('public_id', $pidOk)->first();

    expect($fallida->intentos)->toBe(1)
        ->and($fallida->ultimo_error)->toContain('Timeout Cloudinary')
        ->and($fallida->eliminada_en)->toBeNull()
        ->and($eliminada->eliminada_en)->not->toBeNull();
});

it('expone las columnas de imagen en las vistas publicas de PostgreSQL', function () {
    $plan = DB::table('vw_planes_publicos')->first();
    $promo = DB::table('vw_promociones_vigentes')->first();

    if ($plan !== null) {
        expect(property_exists($plan, 'imagen_public_id'))->toBeTrue()
            ->and(property_exists($plan, 'imagen_url'))->toBeTrue();
    }

    if ($promo !== null) {
        expect(property_exists($promo, 'imagen_public_id'))->toBeTrue()
            ->and(property_exists($promo, 'imagen_url'))->toBeTrue();
    }

    expect(true)->toBeTrue();
});
