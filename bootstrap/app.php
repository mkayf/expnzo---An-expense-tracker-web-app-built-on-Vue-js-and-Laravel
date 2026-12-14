<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\App;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api_guest' => \App\Http\Middleware\GuestUsersOnly::class
        ]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (QueryException|PDOException $e, Request $request) {
            $isConnectionError = str_contains($e->getMessage(), 'SQLSTATE[HY000] [2002]')
                || str_contains($e->getMessage(), 'getaddrinfo')
                || str_contains($e->getMessage(), 'Connection refused')
                || str_contains($e->getMessage(), 'server has gone away');

            if (!$isConnectionError) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Service temporarily unavailable. Please try again later.',
                ], 503);
            }

            return response()->view('errors.db-down', [], 503);
        });

    })
    ->create();