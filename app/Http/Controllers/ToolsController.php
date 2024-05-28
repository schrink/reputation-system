<?php

namespace App\Http\Controllers;


use App\Models\ToolCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ToolsController extends Controller
{
    public function show()
    {
        $tools = ToolCategory::with('tools')->get();


        return Inertia::render('Tools', [
            'tools' => $tools
        ]);
    }
}
