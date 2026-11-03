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
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Admin pages and the shopper account area each send people to their own sign in page.
        $isAdmin = fn (Request $r) => $r->is(config('app.admin_path'), config('app.admin_path').'/*');
        $middleware->redirectGuestsTo(fn (Request $r) => $isAdmin($r) ? route('admin.login') : route('account.login'));
        $middleware->redirectUsersTo(fn (Request $r) => $isAdmin($r) ? route('admin.dashboard') : route('account'));
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'block.guard' => \App\Http\Middleware\BlockGuardMiddleware::class,
        ]);
        // Per-browser device ID cookie, used for device-level blocking and order records.
        $middleware->web(append: [\App\Http\Middleware\DeviceIdMiddleware::class]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
