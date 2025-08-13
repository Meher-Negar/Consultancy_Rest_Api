<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\Routing\Exception\RouteNotFoundException; // Add this import
use App\Helpers\ResponseHelper;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // Handle ValidationException
        $this->renderable(function (ValidationException $e, $request) {
            \Log::info('ValidationException caught', ['errors' => $e->errors()]);
            return ResponseHelper::error(
                message: 'Validation failed',
                status: 422,
                error: $e->errors()
            );
        });

        // Handle AuthenticationException
        $this->renderable(function (AuthenticationException $e, $request) {
            \Log::info('AuthenticationException caught', ['message' => $e->getMessage()]);
            if ($request->expectsJson() || $request->is('api/*')) {
                return ResponseHelper::error(
                    message: 'Unauthenticated',
                    status: 401,
                    error: 'Invalid or missing token'
                );
            }
        });

        // Handle RouteNotFoundException
        $this->renderable(function (RouteNotFoundException $e, $request) {
            \Log::info('RouteNotFoundException caught', ['message' => $e->getMessage()]);
            if ($request->expectsJson() || $request->is('api/*')) {
                return ResponseHelper::error(
                    message: 'Route not found',
                    status: 404,
                    error: 'The requested route does not exist'
                );
            }
        });

        // Handle other uncaught exceptions
        $this->renderable(function (Throwable $e, $request) {
            \Log::error('Uncaught exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return ResponseHelper::error(
                    message: 'An error occurred',
                    status: 500,
                    error: config('app.debug') ? $e->getMessage() : 'Internal Server Error'
                );
            }
        });

        $this->reportable(function (Throwable $e) {
            // Optional: Log all exceptions for debugging
        });
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function render($request, Throwable $exception)
    {
        // Force JSON for API routes
        if ($request->is('api/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        return parent::render($request, $exception);
    }
}