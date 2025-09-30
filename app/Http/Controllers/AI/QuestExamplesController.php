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
     * Get example for a specific category
     */
    public function getExample($category)
    {
        if (!File::exists($this->examplesPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Examples file not found. Please run reputation:quest-dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);

        if (!isset($examples[$category])) {
            return response()->json([
                'success' => false,
                'message' => 'Example not found for category: ' . $category
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $examples[$category]
        ]);
    }

    /**
     * Search for examples by validation type and layout
     */
    public function searchExamples(Request $request)
    {
        if (!File::exists($this->examplesPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Examples file not found. Please run reputation:quest-dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);
        $filtered = [];

        $validationType = $request->input('validation_type');
        $layout = $request->input('layout');
        $scriptPath = $request->input('script_path');

        foreach ($examples as $category => $example) {
            $stepData = $example['step_data'] ?? [];
            $match = true;

            if ($validationType && (!isset($stepData['validation_type']) || $stepData['validation_type'] !== $validationType)) {
                $match = false;
            }

            if ($match && $layout) {
                $hasLayout = false;
                $scriptParams = $stepData['script_params'] ?? [];

                // Check for layout in script_params
                if (isset($scriptParams['layout']) && $scriptParams['layout'] === $layout) {
                    $hasLayout = true;
                } elseif (is_array($scriptParams)) {
                    foreach ($scriptParams as $param) {
                        if (is_array($param) && isset($param['layout']) && $param['layout'] === $layout) {
                            $hasLayout = true;
                            break;
                        }
                    }
                }

                if (!$hasLayout) {
                    $match = false;
                }
            }

            if ($match && $scriptPath && (!isset($stepData['script_path']) || $stepData['script_path'] !== $scriptPath)) {
                $match = false;
            }

            if ($match) {
                $filtered[$category] = $example;
            }
        }

        return response()->json([
            'success' => true,
            'data' => $filtered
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
                'message' => 'Examples file not found. Please run reputation:quest-dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);

        return response()->json([
            'success' => true,
            'data' => $examples
        ]);
    }

    /**
     * Get list of available categories
     */
    public function getAvailableCategories()
    {
        if (!File::exists($this->examplesPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Examples file not found. Please run reputation:quest-dump-examples command first.'
            ], 404);
        }

        $examples = json_decode(File::get($this->examplesPath), true);
        $categories = array_keys($examples);

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }
} 