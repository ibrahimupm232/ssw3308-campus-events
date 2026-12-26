<?php

use App\Exceptions\RegistrationConflictException;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignCorrelationId::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->statefulApi();
        $middleware->throttleApi('api');
        $middleware->redirectGuestsTo('/login');

        if ($hosts = array_filter(explode(',', (string) env('APP_TRUSTED_HOSTS')))) {
            $middleware->trustHosts(at: $hosts);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(RegistrationConflictException::class);

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! ($request->is('api/*') || $request->expectsJson())) {
                return null;
            }

            [$status, $code, $message] = match (true) {
                $e instanceof ValidationException => [422, 'validation_failed', 'The given data was invalid.'],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Authentication is required.'],
                $e instanceof AuthorizationException,
                $e instanceof AccessDeniedHttpException => [403, 'forbidden', 'You are not allowed to perform this action.'],
                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => [404, 'not_found', 'The requested resource was not found.'],
                $e instanceof RegistrationConflictException => [409, 'conflict', $e->getMessage()],
                $e instanceof HttpExceptionInterface => match ($e->getStatusCode()) {
                    403 => [403, 'forbidden', 'You are not allowed to perform this action.'],
                    404 => [404, 'not_found', 'The requested resource was not found.'],
                    419 => [419, 'session_expired', 'Your session expired. Reload and try again.'],
                    429 => [429, 'too_many_requests', 'Too many attempts. Please wait and try again.'],
                    default => [$e->getStatusCode(), 'http_error', 'The request could not be completed.'],
                },
                default => [500, 'server_error', 'Something went wrong. Quote the correlation ID when reporting this.'],
            };

            $body = [
                'status' => $status,
                'code' => $code,
                'message' => $message,
                'correlation_id' => $request->attributes->get('correlation_id'),
            ];

            if ($e instanceof ValidationException) {
                $body['errors'] = $e->errors();
            }

            return response()->json($body, $status);
        });
    })->create();
