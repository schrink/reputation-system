<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\Quest;
use App\Models\QuestStep;
use App\Models\QuestType;
use App\Services\QuestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;

class AIQuestController extends Controller
{
    protected $questService;
    protected $verificationScriptsEndpoint;

    public function __construct(QuestService $questService)
    {
        $this->questService = $questService;
        $this->verificationScriptsEndpoint = config('services.verification.base_url') . '/api/scripts';
    }

    /**
     * Create a new quest via AI
     */
    public function createQuest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'score' => 'required|integer',
            'badge_name' => 'required|string|max:255',
            'badge_description' => 'required|string',
            'badge_benefits' => 'nullable|array',
            'steps' => 'required|array|min:1',
            'steps.*.name' => 'required|string|max:255',
            'steps.*.description' => 'required|string',
            'steps.*.validation_type' => 'required|string|in:manual,automatic',
            'steps.*.script_params' => 'required|array',
        ]);

        // Add custom validation for manual validation type
        foreach ($request->input('steps', []) as $index => $step) {
            if (($step['validation_type'] ?? '') === 'manual') {
                $layout = $step['script_params']['layout'] ?? null;
                if ($layout !== 'input_fields') {
                    $validator->errors()->add(
                        "steps.{$index}.validation_type",
                        'Manual validation is only allowed with input_fields layout type.'
                    );
                }
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $quest = $this->questService->createQuest($request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'Quest created successfully',
                'data' => $quest
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to create quest: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create quest',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * List all available quest types
     */
    public function listQuestTypes()
    {
        $questTypes = QuestType::all();
        
        return response()->json([
            'success' => true,
            'data' => $questTypes
        ]);
    }

    /**
     * Get information about a quest
     */
    public function getQuest($id)
    {
        try {
            $quest = Quest::with(['steps', 'questType'])->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $quest
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Quest not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update an existing quest
     */
    public function updateQuest(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'score' => 'sometimes|integer',
            'quest_type_id' => 'sometimes|exists:quest_types,id',
            'badge_name' => 'sometimes|string|max:255',
            'badge_description' => 'sometimes|string',
            'badge_benefits' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $quest = $this->questService->updateQuest($id, $request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'Quest updated successfully',
                'data' => $quest
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update quest: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update quest',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add a step to an existing quest
     */
    public function addQuestStep(Request $request, $questId)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'validation_type' => 'required|string|in:manual,automatic,quiz',
            'script_params' => 'required|array',
        ]);

        // Add custom validation for manual validation type
        if ($request->input('validation_type') === 'manual') {
            $layout = $request->input('script_params.layout');
            if ($layout !== 'input_fields') {
                $validator->errors()->add(
                    'validation_type',
                    'Manual validation is only allowed with input_fields layout type.'
                );
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $step = $this->questService->addQuestStep($questId, $request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'Quest step added successfully',
                'data' => $step
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to add quest step: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to add quest step',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available verification scripts
     * 
     * This endpoint retrieves all available verification scripts
     * that can be used for automatic verification of quest steps.
     */
    public function getVerificationScripts()
    {
        try {
            $response = Http::get($this->verificationScriptsEndpoint);
            
            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => $response->json()
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve verification scripts',
                'error' => 'API returned status code ' . $response->status()
            ], 500);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve verification scripts: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve verification scripts',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get script parameters for a specific verification script
     * 
     * @param string $scriptName Name of the verification script
     */
    public function getScriptParameters($scriptName)
    {
        try {
            $response = Http::get($this->verificationScriptsEndpoint . '/' . $scriptName);
            
            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => $response->json()
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve script parameters',
                'error' => 'API returned status code ' . $response->status()
            ], $response->status());
        } catch (\Exception $e) {
            Log::error('Failed to retrieve script parameters: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve script parameters',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all existing quests with their dependencies
     * 
     * This endpoint helps AI understand what quests already exist and 
     * their dependency relationships to avoid duplication.
     */
    public function getAllQuests()
    {
        try {
            $quests = Quest::with(['questType', 'dependencies', 'dependentQuests', 'questLabels'])
                ->get()
                ->map(function($quest) {
                    // Include a count of steps for each quest
                    $quest->steps_count = $quest->steps()->count();
                    return $quest;
                });
            
            return response()->json([
                'success' => true,
                'data' => $quests
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve all quests: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve quests',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get detailed quest steps with script parameters
     * 
     * This endpoint retrieves the detailed steps for a specific quest,
     * including their validation scripts and parameters.
     * 
     * @param int $questId The ID of the quest to retrieve steps for
     */
    public function getQuestSteps($questId)
    {
        try {
            $quest = Quest::findOrFail($questId);
            $steps = $quest->steps()->orderBy('sort_order')->get();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'quest' => $quest->only(['id', 'name', 'description']),
                    'steps' => $steps
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve quest steps: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve quest steps',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 