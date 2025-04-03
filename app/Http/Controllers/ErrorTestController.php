<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class ErrorTestController extends Controller
{
    /**
     * Show test page for all error pages
     */
    public function index()
    {
        return Inertia::render('ErrorTest', [
            'errorTypes' => [
                ['code' => 403, 'name' => 'Forbidden'],
                ['code' => 404, 'name' => 'Not Found'],
                ['code' => 500, 'name' => 'Server Error'],
                ['code' => 503, 'name' => 'Service Unavailable'],
            ]
        ]);
    }

    /**
     * Show a specific error page
     */
    public function show($code)
    {
        if (!in_array($code, [403, 404, 500, 503])) {
            abort(404, 'Error page not found');
        }

        return Inertia::render($code)
            ->toResponse(request())
            ->setStatusCode((int)$code);
    }

    /**
     * Trigger a real error with the specified code
     */
    public function trigger($code)
    {
        switch ($code) {
            case 403:
                abort(403, 'Access denied to this resource');
                break;
            case 404:
                abort(404, 'The requested resource was not found');
                break;
            case 500:
                // Actually throw an exception to test real 500 error handling
                throw new \Exception('Test server error');
                break;
            case 503:
                abort(503, 'Service unavailable due to maintenance');
                break;
            default:
                abort(404, 'Error page not found');
        }
    }
} 