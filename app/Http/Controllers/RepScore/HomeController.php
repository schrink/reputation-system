<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        $filePath = $request->query('url'); // Remove urldecode()

        if (!$filePath) {
            return abort(400, 'URL parameter is missing.');
        }

        Log::info('Fetching SVG from URL: ' . $filePath);

        try {
            $svgResponse = Http::get($filePath);

            if ($svgResponse->successful()) {
                return response($svgResponse->body(), 200, [
                    'Content-Type' => 'image/svg+xml',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            } else {
                Log::error('Failed to retrieve SVG.', ['url' => $filePath]);
                return abort(404, 'Failed to retrieve SVG.');
            }
        } catch (\Exception $e) {
            Log::error('Error fetching SVG.', ['error' => $e->getMessage(), 'url' => $filePath]);
            return abort(500, 'Error fetching SVG.');
        }
    }
}
