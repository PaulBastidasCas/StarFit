<?php

use App\Http\Controllers\Admin\BeneficioController;
use App\Http\Controllers\Admin\CajaController as AdminCajaController;
use App\Http\Controllers\Admin\ParametroController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\PromocionController;
use App\Http\Controllers\Admin\RevisionController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Panel\AlertaController;
use App\Http\Controllers\Panel\AsistenciaController;
use App\Http\Controllers\Panel\ClienteController;
use App\Http\Controllers\Panel\MembresiaController;
use App\Http\Controllers\Panel\ProductoController;
use App\Http\Controllers\Panel\RutinaController;
use App\Http\Controllers\Panel\TramiteFechaController;
use App\Http\Controllers\Panel\TurnoCajaController;
use App\Http\Controllers\Panel\VentaController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\PublicoController;
use App\Http\Controllers\RegistroController;
use Illuminate\Support\Facades\Route;

Route::controller(PublicoController::class)->group(function () {
    Route::get('/', 'inicio')->name('publico.inicio');
    Route::get('/servicios', 'servicios')->name('publico.servicios');
    Route::get('/horarios', 'horarios')->name('publico.horarios');
    Route::get('/promociones', 'promociones')->name('publico.promociones');
});

Route::middleware('guest')->group(function () {
    Route::controller(RegistroController::class)->prefix('registro')->name('registro.')->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/enviar-codigo', 'enviarCodigo')->middleware('throttle:5,1')->name('enviar-codigo');
        Route::post('/confirmar-codigo', 'confirmarCodigo')->middleware('throttle:10,1')->name('confirmar-codigo');
        Route::post('/', 'store')->middleware('throttle:5,1')->name('store');
    });

    Route::controller(AuthController::class)->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->middleware('throttle:10,1')->name('login.store');

        Route::get('/forgot-password', 'showForgotPassword')->name('password.request');
        Route::post('/forgot-password', 'sendResetCode')->middleware('throttle:5,1')->name('password.email');
        Route::get('/reset-password', 'showResetPassword')->name('password.reset');
        Route::post('/reset-password', 'resetPassword')->middleware('throttle:10,1')->name('password.update');
    });
});

Route::middleware('auth')->post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('mi-cuenta')
    ->name('portal.')
    ->middleware(['auth', 'rol:cliente'])
    ->controller(PortalController::class)
    ->group(function () {
        Route::get('/', 'miMembresia')->name('membresia');
        Route::get('/pagos', 'historialPagos')->name('pagos');
        Route::get('/compras', 'misCompras')->name('compras');
        Route::get('/rutina', 'miRutina')->name('rutina');
        Route::get('/asistencias', 'misAsistencias')->name('asistencias');
    });

Route::prefix('panel')
    ->name('panel.')
    ->middleware(['auth', 'rol:entrenador,encargado,admin'])
    ->group(function () {
        Route::get('/', function () {
            return request()->user()->rol->nombre === 'entrenador'
                ? redirect()->route('panel.rutinas.index')
                : redirect()->route('panel.asistencia.hoy');
        })->name('inicio');

        Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
        Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])
            ->whereNumber('cliente')
            ->name('clientes.show');

        Route::get('/asistencia', [AsistenciaController::class, 'hoy'])->name('asistencia.hoy');
        Route::get('/alertas/cumpleanos', [AlertaController::class, 'cumpleanos'])->name('alertas.cumpleanos');

        Route::get('/rutinas/{rutina}/pdf', [RutinaController::class, 'pdf'])->name('rutinas.pdf');
        Route::resource('rutinas', RutinaController::class);
    });

Route::prefix('panel')
    ->name('panel.')
    ->middleware(['auth', 'rol:encargado,admin'])
    ->group(function () {
        Route::post('/asistencia/entrada', [AsistenciaController::class, 'entrada'])->name('asistencia.entrada');
        Route::patch('/asistencia/{asistencia}/salida', [AsistenciaController::class, 'salida'])->name('asistencia.salida');

        Route::get('/clientes/crear', [ClienteController::class, 'create'])->name('clientes.create');
        Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::get('/clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
        Route::post('/clientes/{cliente}/verificar-fecha', [ClienteController::class, 'verificarFecha'])
            ->name('clientes.verificar-fecha');

        Route::prefix('membresias')->name('membresias.')->controller(MembresiaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/asignar', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/{membresia}/pagos', 'registrarPago')->name('pago');
            Route::get('/{membresia}/mejorar', 'formMejorar')->name('form-mejorar');
            Route::get('/{membresia}/cotizar-mejora', 'cotizarMejora')->name('cotizar-mejora');
            Route::post('/{membresia}/mejorar', 'mejorar')->name('mejorar');
        });

        Route::prefix('tramites')->name('tramites.')->controller(TramiteFechaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{solicitud}/aplicar', 'aplicar')->name('aplicar');
        });

        Route::resource('productos', ProductoController::class)->except(['show', 'destroy']);
        Route::post('/productos/{producto}/ajustar-stock', [ProductoController::class, 'ajustarStock'])
            ->name('productos.ajustar-stock');
        Route::post('/productos/{producto}/foto', [ProductoController::class, 'actualizarFoto'])
            ->name('productos.foto.actualizar');
        Route::delete('/productos/{producto}/foto', [ProductoController::class, 'quitarFoto'])
            ->name('productos.foto.quitar');

        Route::prefix('ventas')->name('ventas.')->controller(VentaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/crear', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });

        Route::prefix('caja')->name('caja.')->controller(TurnoCajaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/abrir', 'abrir')->name('abrir');
            Route::get('/{turno}/resumen', 'resumen')->name('resumen');
            Route::post('/{turno}/cerrar', 'cerrar')->name('cerrar');
        });

        Route::get('/alertas/vencimientos', [AlertaController::class, 'vencimientos'])->name('alertas.vencimientos');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'rol:admin'])
    ->group(function () {
        Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy']);
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleActivo'])->name('usuarios.estado');

        Route::resource('planes', PlanController::class)
            ->parameters(['planes' => 'plan'])
            ->except(['show', 'destroy']);
        Route::post('/planes/{plan}/imagen', [PlanController::class, 'actualizarImagen'])
            ->name('planes.imagen.actualizar');
        Route::delete('/planes/{plan}/imagen', [PlanController::class, 'quitarImagen'])
            ->name('planes.imagen.quitar');

        // Sin «destroy»: la base no permite borrar beneficios ni promociones (historial y auditoría).
        // Una promoción se retira desactivándola o con su fecha de fin (RF-FID-03.4).
        Route::resource('beneficios', BeneficioController::class)->except(['show', 'destroy']);

        Route::resource('promociones', PromocionController::class)
            ->parameters(['promociones' => 'promocion'])
            ->except(['show', 'destroy']);
        Route::post('/promociones/{promocion}/imagen', [PromocionController::class, 'actualizarImagen'])
            ->name('promociones.imagen.actualizar');
        Route::delete('/promociones/{promocion}/imagen', [PromocionController::class, 'quitarImagen'])
            ->name('promociones.imagen.quitar');

        Route::get('/parametros', [ParametroController::class, 'index'])->name('parametros.index');
        Route::put('/parametros/{parametro}', [ParametroController::class, 'update'])->name('parametros.update');

        Route::prefix('revisiones')->name('revisiones.')->controller(RevisionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/tramites/{solicitud}', 'revisarTramite')->name('tramite');
            Route::post('/turnos/{turno}', 'revisarTurno')->name('turno');
            Route::post('/membresias/{membresia}/cancelar', 'cancelarMembresia')->name('cancelar-membresia');
        });

        Route::get('/informes/caja', [AdminCajaController::class, 'index'])->name('informes.caja');
    });