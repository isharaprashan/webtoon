<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Let same-site pages (Writer Studio, story reader) call /api with the web session cookie.
        $middleware->statefulApi();

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'author' => \App\Http\Middleware\EnsureAuthor::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\BlockBannedUsers::class,
            \App\Http\Middleware\MaintenanceMode::class,
            \App\Http\Middleware\TrackVisit::class,
        ]);
        $middleware->api(append: [
            \App\Http\Middleware\BlockBannedUsers::class,
            \App\Http\Middleware\MaintenanceMode::class,
        ]);
        // Admin pages send signed-out admins to the admin login, not the reader login.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always answer API requests with JSON (e.g. 401 instead of a redirect to /login)
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
