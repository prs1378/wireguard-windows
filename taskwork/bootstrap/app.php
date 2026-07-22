<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetCurrentWorkspace;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // The app always sits behind its own nginx (and optionally the host's
        // reverse proxy with TLS) — trust X-Forwarded-* so https URLs work.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SetCurrentWorkspace::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Inertia visits turn access/session errors into flash toasts
        // instead of a bare error page.
        $exceptions->respond(function ($response, $exception, $request) {
            if ($request->hasHeader('X-Inertia') && in_array($response->getStatusCode(), [403, 419], true)) {
                return back()->with('error', $response->getStatusCode() === 419
                    ? 'نشست شما منقضی شده است؛ لطفاً صفحه را تازه‌سازی کنید.'
                    : 'شما دسترسی لازم برای این عملیات را ندارید.');
            }

            return $response;
        });
    })->create();
