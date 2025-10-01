<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestStep;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DumpQuestStepExamples extends Command
{
    protected $signature = 'reputation:quest-dump-examples 
                          {step_id : The ID of the step to use as an example}
                          {category? : Optional category name to organize examples}
                          {--add-comments : Add explanatory comments to the example}';
    
    protected $description = 'Dump a quest step as an example for the API';

    protected $verificationScriptsEndpoint;

    public function __construct()
    {
        parent::__construct();
        $this->verificationScriptsEndpoint = config('services.verification.base_url') . '/api/scripts';
    }

    public function handle()
    {
        $stepId = $this->argument('step_id');
        $step = QuestStep::findOrFail($stepId);
        $addComments = $this->option('add-comments');
        
        // Determine the step category
        $category = $this->argument('category');
        if (!$category) {
            // Try to determine category from step
            $scriptParams = $step->script_params;
            
            // Find the layout within the script_params
            $layout = null;
            
            if (isset($scriptParams['layout'])) {
                $layout = $scriptParams['layout'];
            } elseif (is_array($scriptParams)) {
                foreach ($scriptParams as $param) {
                    if (is_array($param) && isset($param['layout'])) {
                        $layout = $param['layout'];
                        break;
                    }
                }
            }
            
            // Use validation_type and layout as the default category
            $category = ($step->validation_type ?? 'unknown') . '_' . ($layout ?? 'unknown');
            
            // If we have a script_path, include that in the category
            if (!empty($step->script_path)) {
                $category .= '_' . $step->script_path;
            }
        }
        
        // Fetch script parameters if available
        $scriptInfo = null;
        if (!empty($step->script_path)) {
            try {
                $response = Http::get($this->verificationScriptsEndpoint . '/' . $step->script_path);
                if ($response->successful()) {
                    $scriptInfo = $response->json();
                }
            } catch (\Exception $e) {
                Log::error('Failed to retrieve script parameters: ' . $e->getMessage());
                $this->warn("Could not fetch script info for {$step->script_path}: " . $e->getMessage());
            }
        }
        
        // Create a comprehensive example
        $stepData = [
            'name' => $step->name,
            'description' => $step->description,
            'validation_type' => $step->validation_type,
            'script_path' => $step->script_path,
            'script_params' => $step->script_params
        ];

        // Add structure comments if requested
        if ($addComments) {
            $stepData = $this->addStructureComments($stepData);
        }
        
        $example = [
            'step_data' => $stepData,
            'metadata' => [
                'id' => $step->id,
                'quest_id' => $step->quest_id,
                'category' => $category,
                'script_info' => $scriptInfo,
                'notes' => $this->getStructureNotes($step)
            ]
        ];
        
        // Load existing examples if they exist
        $directory = storage_path('app/quest-examples');
        $jsonPath = $directory . '/step-examples.json';
        $examples = [];
        
        if (File::exists($jsonPath)) {
            $examples = json_decode(File::get($jsonPath), true) ?: [];
        }
        
        // Add or update the example for this category
        $examples[$category] = $example;
        
        // Create the directory if it doesn't exist
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }
        
        // Save all examples back to the file
        File::put($jsonPath, json_encode($examples, JSON_PRETTY_PRINT));
        
        $this->info("Example for '{$category}' has been dumped to: " . $jsonPath);
        $this->info("Current example categories: " . implode(', ', array_keys($examples)));
    }

    /**
     * Generate structural notes for a step based on its configuration
     * 
     * @param QuestStep $step
     * @return array
     */
    protected function getStructureNotes(QuestStep $step)
    {
        $notes = [];
        
        // Check if validation type is script but script_path is missing
        if ($step->validation_type === 'script' && empty($step->script_path)) {
            $notes[] = "IMPORTANT: For script validation type, script_path must be specified.";
        }
        
        // Check for keys in script_params
        $scriptParams = $step->script_params;
        if (is_array($scriptParams)) {
            foreach ($scriptParams as $param) {
                if (is_array($param) && !isset($param['key'])) {
                    $notes[] = "IMPORTANT: Each item in script_params array must have a unique 'key' field";
                    break;
                }
            }
            
            // Check for parameters array inside attributes
            foreach ($scriptParams as $param) {
                if (isset($param['attributes']['parameters']) && is_array($param['attributes']['parameters'])) {
                    foreach ($param['attributes']['parameters'] as $subParam) {
                        if (is_array($subParam) && !isset($subParam['key'])) {
                            $notes[] = "IMPORTANT: Each item in parameters array must have a unique 'key' field";
                            break;
                        }
                    }
                }
            }
        }
        
        // Add layout-specific notes
        $layout = $this->getLayout($step->script_params);
        if ($layout === 'execute_action') {
            $notes[] = "For execute_action layout, make sure to include action_name and parameters.";
        } elseif ($layout === 'input_fields') {
            $notes[] = "For input_fields layout, each field must have key, label, and type.";
        } elseif ($layout === 'quiz') {
            $notes[] = "Quiz must have exactly 4 answers with exactly 1 correct answer.";
        }
        
        return $notes;
    }
    
    /**
     * Extract the layout from script_params
     * 
     * @param array $scriptParams
     * @return string|null
     */
    protected function getLayout($scriptParams)
    {
        if (isset($scriptParams['layout'])) {
            return $scriptParams['layout'];
        }
        
        if (is_array($scriptParams)) {
            foreach ($scriptParams as $param) {
                if (is_array($param) && isset($param['layout'])) {
                    return $param['layout'];
                }
            }
        }
        
        return null;
    }

    /**
     * Add descriptive comments to help understand the structure
     * 
     * @param array $stepData
     * @return array
     */
    protected function addStructureComments($stepData)
    {
        // We can't actually add comments to JSON, but we can add "_comment" fields
        // that Claude can see when reading the examples
        if (isset($stepData['script_params']) && is_array($stepData['script_params'])) {
            $stepData['_structure_comments'] = [
                "IMPORTANT: script_params must match this exact structure",
                "For script validation_type, a valid script_path must be included",
                "Each element in script_params must have a unique key field",
                "Each parameter in parameters array must have a unique key field"
            ];
            
            $stepData['script_params_structure_sample'] = [
                [
                    "key" => "REQUIRED - generate a unique random string here",
                    "layout" => "layout_name", 
                    "attributes" => [
                        "description" => "Description text",
                        "parameters" => [
                            [
                                "key" => "REQUIRED - generate another unique random string here",
                                "layout" => "field",
                                "attributes" => [
                                    "key" => "parameter_name",
                                    "value" => "parameter_value"
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        }
        
        return $stepData;
    }
} 