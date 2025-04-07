<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestStep;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class DumpQuestStepExamples extends Command
{
    protected $signature = 'quest:dump-examples {quest_id}';
    protected $description = 'Dump quest steps as examples for the API';

    public function handle()
    {
        $questId = $this->argument('quest_id');
        $quest = Quest::with('steps')->findOrFail($questId);
        
        $examples = [];
        
        foreach ($quest->steps as $step) {
            $layout = $step->script_params['layout'] ?? 'unknown';
            
            // Create a clean example without unnecessary fields
            $example = [
                'name' => $step->name,
                'description' => $step->description,
                'validation_type' => $step->validation_type,
                'script_params' => $step->script_params
            ];
            
            $examples[$layout] = $example;
        }
        
        // Create the examples directory if it doesn't exist
        $directory = storage_path('app/quest-examples');
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }
        
        // Save the examples to a JSON file
        $jsonPath = $directory . '/step-examples.json';
        File::put($jsonPath, json_encode($examples, JSON_PRETTY_PRINT));
        
        $this->info("Examples have been dumped to: " . $jsonPath);
    }
} 