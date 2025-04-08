<?php

namespace App\Services;

use App\Models\Quest;
use App\Models\QuestStep;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuestService
{
    /**
     * Create a new quest with steps
     *
     * @param array $data
     * @return Quest
     */
    public function createQuest(array $data)
    {
        DB::beginTransaction();

        try {
            // Create the quest
            $quest = Quest::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'score' => $data['score'],
                'quest_type_id' => $data['quest_type_id'],
                'badge_name' => $data['badge_name'],
                'badge_description' => $data['badge_description'],
                'badge_benefits' => $data['badge_benefits'] ?? [],
                'is_team_quest' => $data['is_team_quest'] ?? false,
                'legacy_quest' => $data['legacy_quest'] ?? false,
            ]);

            // Add quest steps
            if (isset($data['steps']) && is_array($data['steps'])) {
                foreach ($data['steps'] as $stepData) {
                    $this->createQuestStep($quest, $stepData);
                }
            }

            // Add quest labels if provided
            if (isset($data['quest_labels']) && is_array($data['quest_labels'])) {
                $quest->questLabels()->sync($data['quest_labels']);
            }

            // Add dependencies if provided
            if (isset($data['dependencies']) && is_array($data['dependencies'])) {
                $quest->dependencies()->sync($data['dependencies']);
            }

            DB::commit();
            return $quest->fresh(['steps', 'questLabels', 'dependencies']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create quest: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing quest
     *
     * @param int $questId
     * @param array $data
     * @return Quest
     */
    public function updateQuest(int $questId, array $data)
    {
        DB::beginTransaction();

        try {
            $quest = Quest::findOrFail($questId);
            
            $fillableData = array_intersect_key($data, array_flip($quest->getFillable()));
            $quest->update($fillableData);

            // Update quest labels if provided
            if (isset($data['quest_labels']) && is_array($data['quest_labels'])) {
                $quest->questLabels()->sync($data['quest_labels']);
            }

            // Update dependencies if provided
            if (isset($data['dependencies']) && is_array($data['dependencies'])) {
                $quest->dependencies()->sync($data['dependencies']);
            }

            DB::commit();
            return $quest->fresh(['steps', 'questLabels', 'dependencies']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update quest: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a quest step
     *
     * @param Quest $quest
     * @param array $stepData
     * @return QuestStep
     */
    protected function createQuestStep(Quest $quest, array $stepData)
    {
        // Validate manual validation type is only used with input_fields layout
        if (($stepData['validation_type'] ?? '') === 'manual') {
            $layout = $stepData['script_params']['layout'] ?? null;
            if ($layout !== 'input_fields') {
                throw new \InvalidArgumentException('Manual validation is only allowed with input_fields layout type.');
            }
        }

        return QuestStep::create([
            'quest_id' => $quest->id,
            'name' => $stepData['name'],
            'description' => $stepData['description'],
            'validation_type' => $stepData['validation_type'],
            'script_path' => $stepData['script_path'] ?? null,
            'script_params' => $stepData['script_params'],
            'media_embed' => $stepData['media_embed'] ?? null,
        ]);
    }

    /**
     * Add a new step to an existing quest
     *
     * @param int $questId
     * @param array $stepData
     * @return QuestStep
     */
    public function addQuestStep(int $questId, array $stepData)
    {
        DB::beginTransaction();

        try {
            $quest = Quest::findOrFail($questId);
            $step = $this->createQuestStep($quest, $stepData);
            
            DB::commit();
            return $step;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add quest step: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete a quest
     *
     * @param int $questId
     * @return bool
     */
    public function deleteQuest(int $questId)
    {
        DB::beginTransaction();

        try {
            $quest = Quest::findOrFail($questId);
            
            // Delete all related steps
            $quest->steps()->delete();
            
            // Delete quest itself
            $quest->delete();
            
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete quest: ' . $e->getMessage());
            throw $e;
        }
    }
} 