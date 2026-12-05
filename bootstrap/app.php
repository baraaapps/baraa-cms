<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Worker 5 wiring: load every module route file that exists.
            // Guarded with file_exists so the app boots before other
            // workers' route files land; each file wraps its own middleware.
            // Plain require (not require_once): PHPUnit boots a fresh app
            // per test in the same process, and require_once would only
            // register these routes for the first app.
            foreach (['auth', 'admin', 'api', 'admin-content', 'admin-media', 'admin-menus', 'admin-platform'] as $file) {
                $path = __DIR__.'/../routes/'.$file.'.php';
                if (file_exists($path)) {
                    require $path;
                }
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Worker 4: role middleware alias (role:admin,editor …).
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
