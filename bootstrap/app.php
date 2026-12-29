<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SecurityLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // The website signs in with a session cookie; other clients use a token.
        $middleware->statefulApi();
        $middleware->append(SecurityHeaders::class);
        $middleware->appendToGroup('api', SecurityLog::class);
        $middleware->alias(['role' => EnsureUserHasRole::class]);
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Every API error has the same shape: {"error": message or messages by field}.
        $exceptions->render(function (ValidationException $e, Request $request) {
            return $request->is('api/*') ? response()->json(['error' => $e->errors()], $e->status) : null;
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            // The framework's 404 names the database model, which callers need not know.
            $message = $e->getStatusCode() === 404 ? 'Not found.' : ($e->getMessage() ?: 'Something went wrong.');

            return response()->json(['error' => $message], $e->getStatusCode(), $e->getHeaders());
        });
    })->create();
