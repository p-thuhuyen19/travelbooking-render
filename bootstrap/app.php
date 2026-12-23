<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Giữ HTTPS cho link ngrok đang dùng, qua proxy local/mạng Docker.
        $middleware->trustProxies(
            at: ['127.0.0.1', '::1', '172.16.0.0/12'],
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->web(append: [\Illuminate\Session\Middleware\AuthenticateSession::class, \App\Http\Middleware\EnsureAccountActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['passengers', 'digits']);
    })->create();
