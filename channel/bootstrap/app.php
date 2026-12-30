<?php

use App\Exceptions\CoreGatewayException;
use App\Http\Middleware\EnsureIdempotencyKey;
use App\Http\Middleware\EnsurePinSetup;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'idempotency' => EnsureIdempotencyKey::class,
            'pin.setup' => EnsurePinSetup::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (CoreGatewayException $exception, Request $request) {
            $message = data_get($exception->payload, 'message');
            $message = is_string($message) && trim($message) !== ''
                ? $message
                : $exception->getMessage();
            $status = $exception->status >= 400 && $exception->status < 600
                ? $exception->status
                : 502;

            if (! $request->is('api/*') && ! $request->expectsJson()) {
                abort($status, $message);
            }

            return response()->json([
                'message' => $message,
                'errors' => $exception->payload,
            ], $status);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
