<?php

declare(strict_types=1);

use App\Mail\CodigoSeguridadMail;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

uses(DatabaseTransactions::class);

it('bloquea acceso de invitados a endpoints de panel y admin', function () {
    $producto = Producto::create([
        'nombre'       => 'Agua Mineral',
        'precio'       => 1.50,
        'stock'        => 20,
        'stock_minimo' => 5,
        'activo'       => true,
    ]);

    $this->post(route('panel.productos.foto.actualizar', $producto))
        ->assertRedirect();

    $this->delete(route('panel.productos.foto.quitar', $producto))
        ->assertRedirect();
});

it('deniega con 403 el acceso de un cliente a rutas de panel y admin', function () {
    $rolCliente = Rol::where('nombre', 'cliente')->first();

    if (! $rolCliente) {
        $this->markTestSkipped('No existe el rol cliente en la tabla roles.');
    }

    $cliente = new Usuario([
        'rol_id' => $rolCliente->id,
        'nombre' => 'Cliente Prueba',
        'email'  => 'cliente.prueba@starfit.local',
        'activo' => true,
    ]);
    $cliente->setRelation('rol', $rolCliente);

    $this->actingAs($cliente)
        ->get(route('admin.planes.index'))
        ->assertForbidden();
});

it('rechaza archivos no permitidos o mayores a 2MB en ImagenRequest', function () {
    $usuario = Usuario::with('rol')
        ->where('activo', true)
        ->get()
        ->first(fn (Usuario $u): bool => in_array($u->rol?->nombre, ['admin', 'encargado'], true));

    if (! $usuario) {
        $this->markTestSkipped('No hay usuarios activos con rol admin o encargado en la base.');
    }

    $producto = Producto::create([
        'nombre'       => 'Barra Proteica',
        'precio'       => 3.00,
        'stock'        => 15,
        'stock_minimo' => 3,
        'activo'       => true,
    ]);

    $this->actingAs($usuario)
        ->post(route('panel.productos.foto.actualizar', $producto), [
            'imagen' => UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('imagen');

    $this->actingAs($usuario)
        ->post(route('panel.productos.foto.actualizar', $producto), [
            'imagen' => UploadedFile::fake()->create('pesada.png', 2500, 'image/png'),
        ])
        ->assertSessionHasErrors('imagen');
});

it('verifica la configuracion del mailer brevo y el despacho de CodigoSeguridadMail', function () {
    expect(config('mail.mailers.brevo'))->not->toBeNull();

    Mail::fake();

    Mail::to('cliente.prueba@starfit.ec')->send(new CodigoSeguridadMail('482910', 'verificacion'));

    Mail::assertSent(CodigoSeguridadMail::class, static function (CodigoSeguridadMail $mail): bool {
        return $mail->hasTo('cliente.prueba@starfit.ec');
    });
});

it('procesa subida y eliminacion HTTP completa en productos, planes y promociones', function () {
    $admin = Usuario::with('rol')
        ->where('activo', true)
        ->get()
        ->first(fn (Usuario $u): bool => $u->rol?->nombre === 'admin');

    if (! $admin) {
        $this->markTestSkipped('No existe un usuario admin activo.');
    }

    $cloud = config('imagenes.cloud_name') ?: 'bo7o0sty';
    $uploadApi = Mockery::mock(\Cloudinary\Api\Upload\UploadApi::class);
    $uploadApi->shouldReceive('upload')
        ->times(3)
        ->andReturn(
            new \Cloudinary\Api\ApiResponse(['public_id' => 'starfit/productos/http-1', 'secure_url' => "https://res.cloudinary.com/{$cloud}/image/upload/v1/starfit/productos/http-1.png"], []),
            new \Cloudinary\Api\ApiResponse(['public_id' => 'starfit/planes/http-1', 'secure_url' => "https://res.cloudinary.com/{$cloud}/image/upload/v1/starfit/planes/http-1.png"], []),
            new \Cloudinary\Api\ApiResponse(['public_id' => 'starfit/promociones/http-1', 'secure_url' => "https://res.cloudinary.com/{$cloud}/image/upload/v1/starfit/promociones/http-1.png"], []),
        );
    $uploadApi->shouldReceive('destroy')
        ->times(3)
        ->andReturn(new \Cloudinary\Api\ApiResponse(['result' => 'ok'], []));

    $cloudinary = Mockery::mock(\Cloudinary\Cloudinary::class);
    $cloudinary->shouldReceive('uploadApi')->andReturn($uploadApi);
    app()->instance(\Cloudinary\Cloudinary::class, $cloudinary);

    $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $img = fn () => UploadedFile::fake()->createWithContent('ok.png', $bytes);

    $producto = Producto::create(['nombre' => 'HTTP Prod', 'precio' => 10, 'stock' => 5, 'stock_minimo' => 1, 'activo' => true]);
    $plan = \App\Models\Plan::create(['nombre' => 'HTTP Plan', 'duracion_dias' => 30, 'precio' => 30, 'activo' => true]);
    $promo = \App\Models\Promocion::create([
        'plan_id' => $plan->id, 'titulo' => 'HTTP Promo',
        'fecha_inicio' => now()->toDateString(), 'fecha_fin' => now()->addDays(7)->toDateString(),
        'descuento_pct' => 10, 'activa' => true,
    ]);

    $this->actingAs($admin)->post(route('panel.productos.foto.actualizar', $producto), ['imagen' => $img()])->assertSessionHasNoErrors();
    expect($producto->fresh()->imagen_public_id)->toBe('starfit/productos/http-1');
    $this->actingAs($admin)->delete(route('panel.productos.foto.quitar', $producto))->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.planes.imagen.actualizar', $plan), ['imagen' => $img()])->assertSessionHasNoErrors();
    expect($plan->fresh()->imagen_public_id)->toBe('starfit/planes/http-1');
    $this->actingAs($admin)->delete(route('admin.planes.imagen.quitar', $plan))->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.promociones.imagen.actualizar', $promo), ['imagen' => $img()])->assertSessionHasNoErrors();
    expect($promo->fresh()->imagen_public_id)->toBe('starfit/promociones/http-1');
    $this->actingAs($admin)->delete(route('admin.promociones.imagen.quitar', $promo))->assertSessionHasNoErrors();
});