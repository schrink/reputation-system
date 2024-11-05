<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        return Inertia::render('RepScore/HomePage', [
            'title' => 'Reputation Score',
        ]);
    }

    public function fetchSvg(Request $request)
    {
        $filePath = urldecode($request->query('url'));

        if (!$filePath) {
            return abort(400, 'URL parameter is missing.');
        }

        try {
            // Fetch the SVG from the specified URL
            $svgResponse = Http::get($filePath);

            if ($svgResponse->successful()) {
                return response($svgResponse->body(), 200, [
                    'Content-Type' => 'image/svg+xml',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            } else {
                return abort(404, 'Failed to retrieve SVG.');
            }
        } catch (\Exception $e) {
            return abort(500, 'Error fetching SVG.');
        }
    }
}
