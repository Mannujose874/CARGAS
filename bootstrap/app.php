<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\VerificarSesion;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Revisa en cada petición que el usuario siga activo y sin contraseña pendiente de cambio.
        $middleware->web(append: [
            VerificarSesion::class,
        ]);

        // A dónde manda el middleware "guest" a quien ya inició sesión.
        // (Antes iba a "/", que volvía a /login y se formaba un ciclo de redirecciones.)
        $middleware->redirectUsersTo(
            fn (Request $request) => AuthController::inicio($request->user())
        );

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();