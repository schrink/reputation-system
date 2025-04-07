<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;

class QuestExamplesController extends Controller
{
    protected $examplesPath;

    public function __construct()
    {
        $this->examplesPath = storage_path('app/quest-examples/step-examples.json');
    }

    /**
     * Get example for a specific layout type
     */
    public function getLayoutExample($layoutType)
    {
        if (!File::exists($this->examplesPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Examples file not found. Please run quest:dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);

        if (!isset($examples[$layoutType])) {
            return response()->json([
                'success' => false,
                'message' => 'Example not found for layout type: ' . $layoutType
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $examples[$layoutType]
        ]);
    }

    /**
     * Get all available examples
     */
    public function getAllExamples()
    {
        if (!File::exists($this->examplesPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Examples file not found. Please run quest:dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);

        return response()->json([
            'success' => true,
            'data' => $examples
        ]);
    }

    /**
     * Get list of available layout types
     */
    public function getAvailableLayouts()
    {
        if (!File::exists($this->examplesPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Examples file not found. Please run quest:dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);
        $layouts = array_keys($examples);

        return response()->json([
            'success' => true,
            'data' => $layouts
        ]);
    }
} 