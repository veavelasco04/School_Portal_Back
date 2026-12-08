<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'               => RoleMiddleware::class,
            'permission'         => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        $fail = fn (string $message, int $status) => response([
            "success" => false,
            "message" => $message,
            "others"  => [],
        ], $status);

        // Business-rule violations thrown by the services
        $exceptions->render(fn (DomainException $e) => $fail($e->getMessage(), 422));

        // "You are not assigned to this class", $this->authorize() failures
        $exceptions->render(fn (AccessDeniedHttpException $e) => $fail($e->getMessage() ?: "Permission not granted!", 403));

        // Missing Spatie role or permission
        $exceptions->render(fn (UnauthorizedException $e) => $fail("Permission not granted!", 403));

        $exceptions->render(fn (AuthenticationException $e) => $fail("Unauthorized!", 401));

        // Route binding misses arrive here as NotFoundHttpException
        $exceptions->render(fn (NotFoundHttpException $e) => $fail(
            $e->getPrevious() instanceof ModelNotFoundException ? "Id Not Found!" : "Route Not Found!",
            404
        ));

        // $request->validate() inside a controller
        $exceptions->render(fn (ValidationException $e) => response([
            "success" => false,
            "errors"  => $e->errors(),
            "message" => "Request didn't pass the validation!",
            "others"  => [],
        ], 400));
    })->create();