<?php

use App\Support\PortalErrorLogger;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['logout']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('portal-api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof HttpExceptionInterface) {
                return null; // Let Laravel handle normal 401/403/404/422 responses
            }

            $code = PortalErrorLogger::capture($e, 'GlobalExceptionGuard', $request);

            if ($request->is('api/*') || $request->is('portal-api/*') || $request->expectsJson()) {
                return response()->json([
                    'error'      => "An unexpected system error occurred. Reference: {$code}",
                    'error_code' => $code,
                ], 500);
            }

            return response()->view('errors.portal-fallback', [
                'errorCode' => $code,
            ], 500);
        });
    })->create();
