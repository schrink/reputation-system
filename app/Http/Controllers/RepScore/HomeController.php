<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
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
        $fileUrl = $request->query('url');

        if (!$fileUrl) {
            return abort(400, 'URL parameter is missing.');
        }

        Log::info('Fetching SVG from URL: ' . $fileUrl);

        try {
            // Parse the URL to extract the path
            $urlPath = parse_url($fileUrl, PHP_URL_PATH);

            // Remove '/storage/' from the beginning of the path
            $storagePath = ltrim($urlPath, '/storage/');

            // Determine the appropriate disk based on the path
            if (strpos($storagePath, 'badge-elements/backgrounds/') === 0) {
                $disk = 'badge_elements_backgrounds';
                $relativePath = substr($storagePath, strlen('badge-elements/backgrounds/'));
            } elseif (strpos($storagePath, 'badge-elements/figures/') === 0) {
                $disk = 'badge_elements_figures';
                $relativePath = substr($storagePath, strlen('badge-elements/figures/'));
            } else {
                Log::error('Invalid SVG path.', ['path' => $storagePath]);
                return abort(404, 'Invalid SVG path.');
            }

            if (Storage::disk($disk)->exists($relativePath)) {
                $svgContent = Storage::disk($disk)->get($relativePath);
                return response($svgContent, 200, [
                    'Content-Type' => 'image/svg+xml',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            } else {
                Log::error('SVG file not found in storage.', ['disk' => $disk, 'path' => $relativePath]);
                return abort(404, 'SVG file not found.');
            }
        } catch (\Exception $e) {
            Log::error('Error fetching SVG.', ['error' => $e->getMessage(), 'url' => $fileUrl]);
            return abort(500, 'Error fetching SVG.');
        }
    }
}
