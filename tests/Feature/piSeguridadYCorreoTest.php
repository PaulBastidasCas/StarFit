<?php

declare(strict_types=1);

use App\Mail\CodigoSeguridadMail;
use App\Models\Producto;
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

it('rechaza archivos no permitidos o mayores a 2MB en ImagenRequest', function () {
    $usuario = Usuario::where('activo', true)->first();

    if (! $usuario) {
        $this->markTestSkipped('No hay usuarios activos en la base para probar la sesion.');
    }

    $producto = Producto::create([
        'nombre'       => 'Barra Proteica',
        'precio'       => 3.00,
        'stock'        => 15,
        'stock_minimo' => 3,
        'activo'       => true,
    ]);

    // Archivo PDF invalido
    $this->actingAs($usuario)
        ->post(route('panel.productos.foto.actualizar', $producto), [
            'imagen' => UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('imagen');

    // Imagen mayor a 2048 KB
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