<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use App\Models\RepSysFAQ;
use Illuminate\Support\Facades\URL;
use League\CommonMark\CommonMarkConverter;


class HomeController extends Controller
{
    public function index()
    {

        return redirect()->route('rep.index');
//        return Inertia::render('RepScore/HomePage', [
//            'title' => 'Reputation System',
//        ]);
    }

    public function landing(Request $request){

        if(Auth::check()){
            return redirect()->route('rep.dashboard');
        }

        if($request->has('re')) {
            Cookie::queue('re', $request->get('re'), 60 * 24 * 30, null, null, false, false);
        }

        $converter = new CommonMarkConverter();

        $repSysFAQ = RepSysFAQ::select('question', 'answer', 'sort_order')
            ->orderBy('sort_order')
            ->get();

        $mappedRepSysFaq = $repSysFAQ->map(function($item) use ($converter){
            $item->answer = $converter->convertToHtml($item->answer)->getContent();
            return $item;
        });

        return Inertia::render('RepScore/LandingPage', [
            'title' => env('APP_ENV') === 'local' ? '🧪 Reputation System - Apex Fusion' : 'Reputation System - Apex Fusion',
            'repSysFAQ' => $repSysFAQ,
            'meta'=>[
                'description'=>'The Reputation System measures your contributions and influence within the Apex Fusion community. By participating in quests and engaging with others, you can build a profile that showcases your expertise and commitment, highlighting your achievements and value to the community.',
                'title'=> env('APP_ENV') === 'local' ? '🧪 Reputation System - Apex Fusion' : 'Reputation System - Apex Fusion',
                'og:image'=> asset('reputation-system-thumbnail.png'),
                'og:url'=> URL::to('/'),
            ]
        ]);
    }

    private function findAndParseMarkdown(String $path){
        if (File::exists($path)) {
            $markdownContent = File::get($path);
            return \Illuminate\Support\Str::markdown($markdownContent);
        }
        return null;
    }

    public function reputationTerms(){
        $html = $this->findAndParseMarkdown(resource_path('markdown/terms.reputation.md'));
        if ($html) return Inertia::render('TermsOfService', ['terms' => $html]);
        return abort('404');
    }

    public function reputationPrivacyPolicy(){
        $html = $this->findAndParseMarkdown(resource_path('markdown/policy.reputation.md'));
        if ($html) return Inertia::render('PrivacyPolicy', ['policy' => $html]);
        return abort('404');
    }

    public function developersTerms(){
        $html = $this->findAndParseMarkdown(resource_path('markdown/terms.md'));
        if ($html) return Inertia::render('TermsOfService', ['terms' => $html]);
        return abort('404');
    }

    public function developersPrivacyPolicy(){
        $html = $this->findAndParseMarkdown(resource_path('markdown/policy.md'));
        if ($html) return Inertia::render('PrivacyPolicy', ['policy' => $html]);
        return abort('404');
    }

    public function fetchSvg(Request $request)
    {
        $fileUrl = $request->query('url');

        if (!$fileUrl) {
            Log::error('URL parameter is missing.');
            return abort(400, 'URL parameter is missing.');
        }

        //Log::info('Fetching SVG from URL: ' . $fileUrl);

        try {
            // Parse the URL to extract the path
            $urlPath = parse_url($fileUrl, PHP_URL_PATH);
           // Log::info('Parsed URL Path:', ['urlPath' => $urlPath]);

            // Check if the path starts with '/storage/'
            if (strpos($urlPath, '/storage/') !== 0) {
            //    Log::error('URL path does not start with /storage/', ['urlPath' => $urlPath]);
                return abort(404, 'Invalid SVG path.');
            }

            // Remove '/storage/' from the beginning of the path
            $storagePath = substr($urlPath, strlen('/storage/'));
           // Log::info('Storage Path after removing /storage/ prefix:', ['storagePath' => $storagePath]);

            // Determine the appropriate disk based on the path
            if (strpos($storagePath, 'badge-elements/backgrounds/') === 0) {
                $disk = 'badge_elements_backgrounds';
                $relativePath = substr($storagePath, strlen('badge-elements/backgrounds/'));
            } elseif (strpos($storagePath, 'badge-elements/figures/') === 0) {
                $disk = 'badge_elements_figures';
                $relativePath = substr($storagePath, strlen('badge-elements/figures/'));
            } else {
                Log::error('Invalid SVG path.', ['storagePath' => $storagePath]);
                return abort(404, 'Invalid SVG path.');
            }

          //  Log::info('Determined Storage Disk and Path:', ['disk' => $disk, 'relativePath' => $relativePath]);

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
