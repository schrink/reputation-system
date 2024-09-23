<?php

namespace App\Http\Controllers;

use App\Models\App;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AppStoreController extends Controller
{
    public function apps()
    {
        $apps = App::all();
//        $apps = [
//            ['id' => 1, 'name' => 'BlockScan', 'slug' => 'blockscan', 'description' => 'Blockchain Scanner', 'image' => '/images/blockscan.png'],
//            ['id' => 2, 'name' => 'DeFi King', 'slug' => 'defi-king', 'description' => 'DeFi Management', 'image' => '/images/defi-king.png'],
//        ];

        return Inertia::render('Apps/AppsPage', [
            'apps' => $apps,
            'title' => 'App Store - Apps',
        ]);
    }

    public function highlights()
    {
        $highlights = [
            ['id' => 1, 'title' => 'DeFi Universe', 'slug' => 'defi-universe', 'description' => 'Stake and earn!', 'image' => '/images/defi-universe.png'],
        ];

        return Inertia::render('Apps/HighlightsPage', [
            'highlights' => $highlights,
            'title' => 'App Store - Highlights',
        ]);
    }

    public function comingSoon()
    {
        return Inertia::render('Apps/ComingSoonPage', [
            'title' => 'App Store - Coming Soon',
        ]);
    }

    public function submit()
    {
        return Inertia::render('Apps/SubmitAppPage', [
            'title' => 'App Store - Submit App',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'tags' => 'nullable|string',
            'ui_url' => 'nullable|url',
            'github_repo' => 'nullable|url',
            'apex_join' => 'boolean',
            'apex_nexus' => 'boolean',
            'text_tutorial' => 'nullable|string',
            'cover_image' => 'nullable|image',
            'thumbnail' => 'nullable|image',
            'screens.*' => 'nullable|image',
            'feature_list' => 'nullable|string',
            'release_date' => 'nullable|date',
            'available_now' => 'boolean',
        ]);

        $app = App::create($validated);
        // handle media uploads and other logic

        return redirect()->route('apps.show', $app);
    }

    public function single(App $app)
    {
        return Inertia::render('Apps/SingleAppPage', [
            'app' => $app,
            'version' => ''
        ]);
    }
}
