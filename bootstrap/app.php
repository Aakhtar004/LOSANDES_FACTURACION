<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class, // Middleware para verificar roles
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class, // Middleware para verificar permisos de roles (útil si en el futuro se agregan permisos específicos)
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class, // Middleware para verificar roles o permisos de roles (útil para flexibilidad futura)
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
