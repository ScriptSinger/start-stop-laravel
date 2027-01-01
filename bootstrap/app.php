<?php

use App\Http\Middleware\AccessLogMiddleware;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\RedirectLegacyIndex;
use App\Http\Middleware\RememberStorefrontPromo;
use App\Http\Middleware\RequestIdMiddleware;
use App\Http\Middleware\TrackCustomerActivity;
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
        $middleware->alias([
            'noindex' => NoIndex::class,
        ]);

        // На сервере https принимает Traefik и передаёт запрос дальше по http
        // с заголовками X-Forwarded-*. Без доверия к ним Laravel строит ссылки
        // на стили и скрипты с http://, и браузер блокирует их на https-странице.
        // Снаружи до nginx можно добраться только через Traefik.
        $middleware->trustProxies(at: '*');
        $middleware->encryptCookies(except: ['_ym_uid']);

        $middleware->web(prepend: [
            RedirectLegacyIndex::class,
        ], append: [
            RequestIdMiddleware::class,
            AccessLogMiddleware::class,
            TrackCustomerActivity::class,
            RememberStorefrontPromo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash('smart-token');

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
