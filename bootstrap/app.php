<?php

declare(strict_types=1);

use App\Support\PostgresErrorMapper;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\VerificarRol;
use App\Http\Middleware\VerificarUsuarioActivo;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            VerificarUsuarioActivo::class,
        ]);

        $middleware->alias([
            'rol' => VerificarRol::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (QueryException $e, Request $request) {
            $mapped = PostgresErrorMapper::map($e);

            if ($mapped === null) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $mapped['message'],
                    'code'    => $mapped['code'],
                ], $mapped['status']);
            }

            if ($request->isMethod('GET')) {
                return redirect('/')
                    ->with('error', $mapped['message']);
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', $mapped['message']);
        });
    })
    ->create();
