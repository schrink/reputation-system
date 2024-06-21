<?php

namespace App\Http\Controllers;

use App\Models\Spo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use ZipArchive;

class SpoController extends Controller
{
    public function index()
    {

        $spos = Spo::where('user_id', auth()->id())->get();

        return Inertia::render('SPO/Index', [
            'spos' => $spos,
        ]);
    }

    public function create()
    {
        return Inertia::render('SPO/Create', [
            'spo' => [

            ]
        ]);
    }

    public function store(Request $request)
    {
        // Validate the request data
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'ticker' => 'required|string|max:255',
            'homepage' => 'required|url|max:255',
            'info.url_png_icon_64x64' => 'nullable|mimes:png|max:40', // validate as an image and max size 40kb
            'info.url_png_logo' => 'nullable|mimes:png|max:50', // validate as an image and max size 50kb
            'info.location' => 'nullable|string|max:255',
            'info.social.*' => 'nullable|string|max:255',
            'info.company.*' => 'nullable|string|max:255',
            'info.about.*' => 'nullable|string|max:255',
        ]);

        // Find the SPO or create a new one
        $spo = null;
        if ($request->input('id')) {
            $spo = Spo::findOrFail($request->input('id'));
            if ($spo->user_id != auth()->user()->id) {
                abort(403);
            }
        } else {
            $spo = new Spo;
        }
        // Create a new SPO with the request data
        $spo->user_id = auth()->user()->id;
        $spo->name = $request->input('name');
        $spo->description = $request->input('description');
        $spo->ticker = $request->input('ticker');
        $spo->homepage = $request->input('homepage');

        // Handle the icon and photo uploads
        $info = $request->input('info') ?? [];

        if ($request->hasFile('info.url_png_icon_64x64')) {
            $iconPath = $request->file('info.url_png_icon_64x64')->store('icons', 'public');
            $info['url_png_icon_64x64'] = $iconPath;
        }

        if ($request->hasFile('info.url_png_logo')) {
            $logoPath = $request->file('info.url_png_logo')->store('logos', 'public');
            $info['url_png_logo'] = $logoPath;
        }

        $spo->info = $info;

        // Save the SPO
        $spo->save();

        // Redirect the user back with a success message
        return redirect()->route('spo.index')->with('success', 'SPO created successfully!');
    }

    public function edit($id)
    {
        $spo = Spo::findOrFail($id);
        return Inertia::render('SPO/Create', [
            'spo' => $spo
        ]);
    }

    public function show($id)
    {
        $spo = Spo::findOrFail($id);
        $spo->makeHidden(['id', 'user_id', 'created_at', 'updated_at', 'info']);
        $spoArray = $spo->toArray();
        $spoArray['extended'] = env('APP_URL') . '/spo/' . $id . '/extended';

        return response()->json($spoArray);
    }

    public function extended($id)
    {
        $spo = Spo::findOrFail($id);
        $spo->makeHidden(['id', 'user_id', 'created_at', 'updated_at']);
        $spoArray = $spo->toArray();

        if (isset($spoArray['info']['url_png_icon_64x64'])) {
            $spoArray['info']['url_png_icon_64x64'] = env('APP_URL') . '/storage/' . $spoArray['info']['url_png_icon_64x64'];
        }
        if (isset($spoArray['info']['url_png_logo'])) {
            $spoArray['info']['url_png_logo'] = env('APP_URL') . '/storage/' . $spoArray['info']['url_png_logo'];
        }

        return response()->json(['info' => $spoArray['info']]);
    }


    public function downloadMetadata($id)
    {
        $spo = Spo::findOrFail($id);
        $spoInfo = $spo->info;
        // Generate metadata.json
        $spo->makeHidden(['id', 'user_id', 'created_at', 'updated_at', 'info']);
        $metadata = $spo->toArray();
        $metadata['extended'] = "<URL to the extended metadata file>";
        $metadataJson = json_encode($metadata);
        Storage::disk('local')->put('metadata.json', $metadataJson);

        // Generate metadata_extended.json
        $spoArray = ['info' => $spoInfo];

        if (isset($spoArray['info']['url_png_icon_64x64'])) {
            $spoArray['info']['url_png_icon_64x64'] = "<URL to the icon file>";
        }
        if (isset($spoArray['info']['url_png_logo'])) {
            $spoArray['info']['url_png_logo'] = "<URL to the logo file>";
        }

        $extendedMetadataJson = json_encode($spoArray);

        Storage::disk('local')->put('metadata_extended.json', $extendedMetadataJson);

        // Generate README.txt
        $readmeContent = "IMPORTANT: If you don't want to use Apex Fusion metadata hosting, these JSON files and images should be hosted on a webserver where they will be available from the internet. Also make sure to update URLs in supplied JSON files accordingly. Only url to metadata.json should be entered as the metadata URL when registering your stake pool on Apex Fusion.";
        Storage::disk('local')->put('README.txt', $readmeContent);

        // Create a zip file and add the metadata files
        $zip = new ZipArchive;
        $zipPath = storage_path('app/metadata.zip');
        if ($zip->open($zipPath, ZipArchive::CREATE) === TRUE) {
            $zip->addFile(storage_path('app/metadata.json'), 'metadata.json');
            $zip->addFile(storage_path('app/metadata_extended.json'), 'metadata_extended.json');
            $zip->addFile(storage_path('app/README.txt'), 'README.txt');
            // Add the icon and logo files if they exist
            if (isset($spoInfo['url_png_icon_64x64']) && Storage::disk('public')->exists($spoInfo['url_png_icon_64x64'])) {
                $zip->addFile(storage_path('app/public/' . $spoInfo['url_png_icon_64x64']), 'icon.png');
            }
            if (isset($spoInfo['url_png_logo']) && Storage::disk('public')->exists($spoInfo['url_png_logo'])) {
                $zip->addFile(storage_path('app/public/' . $spoInfo['url_png_logo']), 'logo.png');
            }
            $zip->close();
        }

        // Delete the original metadata files
        Storage::disk('local')->delete('metadata.json');
        Storage::disk('local')->delete('metadata_extended.json');

        // Return the zip file as a download response
        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    public function destroy($id)
    {
        $spo = Spo::findOrFail($id);
        if ($spo->user_id != auth()->user()->id) {
            abort(403);
        }
        $spo->delete();
        return redirect()->route('spo.index')->with('success', 'SPO deleted successfully!');
    }
}
