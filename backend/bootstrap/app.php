<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Daftarkan alias middleware di sini
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'auth' => \App\Http\Middleware\Authenticate::class,
            'murid.auth' => \App\Http\Middleware\MuridAuth::class,
            'admin.auth' => \App\Http\Middleware\AdminAuth::class,
            'guru.auth' => \App\Http\Middleware\GuruAuth::class,
            'canTeach' => \App\Http\Middleware\EnsureTeacherCanTeach::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, $request) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated',
            ], 401);
        });
    })
    ->create();