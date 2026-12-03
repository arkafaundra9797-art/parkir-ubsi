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
        // Webhook gateway = server ke server; dilindungi tanda tangan, bukan CSRF
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        // Hanya bila aplikasi berada di belakang proxy/HTTPS terminator (Cloudflare, load balancer, dsb.)
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();