<?php

namespace App\Services;

use App\Models\PromptTemplate;
use Illuminate\Support\Facades\Log;

class PromptService
{
    public function getPrompt(string $slug, array $providedReplacements = [])
    {
        // Fetch the template using the slug
        $promptTemplate = PromptTemplate::where('slug', $slug)->with('replacements')->first();

        if (!$promptTemplate) {
            throw new \Exception("Prompt with slug {$slug} not found.");
        }

        $replacementsFromDB = $promptTemplate->replacements;

        $finalReplacements = [];
        foreach ($replacementsFromDB as $replacement) {
            $variable = '{{' . $replacement->variable . '}}';

            if (isset($providedReplacements[$replacement->variable])) {
                try {
                    $finalReplacements[$variable] = $providedReplacements[$replacement->variable];
                } catch (\Exception $e) {
                    throw new \Exception("Error processing replacement for variable {$variable}: " . $e->getMessage());
                }
            } else {
                // Use eval to execute the Eloquent query
                try {
                    $finalReplacements[$variable] = eval('return ' . $replacement->eloquent_query . ';');
                } catch (\Exception $e) {
                    throw new \Exception("Error processing replacement for variable {$variable}: " . $e->getMessage());
                }
            }
        }


        // Replace the variables in the prompt text
        $prompt = str_replace(array_keys($finalReplacements), array_values($finalReplacements), $promptTemplate->text);
        $role = str_replace(array_keys($finalReplacements), array_values($finalReplacements), $promptTemplate->role);
        $outputStructure = str_replace(array_keys($finalReplacements), array_values($finalReplacements), $promptTemplate->output_structure);
        $prompt .= "/n {$outputStructure}";
        $result = [
            'role' => $role,
            'model' => $promptTemplate->chatgpt_model,
            'prompt' => $prompt,
        ];
        //Log::channel('single')->info("Prompt: {$prompt}");
        return $result;
    }
}
