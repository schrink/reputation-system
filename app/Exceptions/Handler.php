<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Handler extends ExceptionHandler
{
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
        // Register a specific handler for NotFoundHttpException (404 errors)
        $this->renderable(function (NotFoundHttpException $e, $request) {
            Inertia::setRootView('app');
            return Inertia::render('404')
                ->toResponse($request)
                ->setStatusCode(404);
        });

        // Register handlers for other HTTP exceptions
        $this->renderable(function (HttpException $e, $request) {
            if (!app()->environment(['local', 'testing'])) {
                Inertia::setRootView('app');
                
                // Match status code to the appropriate error page
                if (in_array($e->getStatusCode(), [403, 500, 503])) {
                    return Inertia::render((string) $e->getStatusCode())
                        ->toResponse($request)
                        ->setStatusCode($e->getStatusCode());
                }
            }
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        return parent::render($request, $e);
    }
} 