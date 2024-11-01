<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\QuestUserCompletion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class QuestController extends Controller
{
    // WEB Methods
    public function index()
    {
        $user = Auth::user();
        $reputationScoreCategory = $user->getReputationCategoryData();

        $quests = Quest::whereDoesntHave('userCompletions', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with([
                'steps.stepCompletions' => function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                },
                'questActivities.reputationScoreCategory',
            ])
            ->get();

        $formattedQuests = QuestResource::collection($quests)->toArray(request());

        return Inertia::render('RepScore/Quests', [
            'title' => 'Quests',
            'reputationScoreCategory' => $reputationScoreCategory,
            'quests' => QuestResource::collection($quests)->toArray(request()),
        ]);
    }

    public function preview(Quest $quest)
    {
        $reputationScoreCategory = Auth::user()->getReputationCategoryData();

        // Ensure all necessary relationships are loaded
        $quest->load([
            'steps.stepCompletions' => function ($query) {
                $query->where('user_id', Auth::id());
            },
            'questActivities.reputationScoreCategory',
            'questLabels',
        ]);

        return Inertia::render('RepScore/QuestPreview', [
            'quest' => (new QuestResource($quest))->toArray(request()), // Convert to array
            'reputationScoreCategory' => $reputationScoreCategory,
            'isPreview' => true,
        ]);
    }


    // API Methods
    public function checkAnswer(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
            'answers' => 'required|array',
            'answers.*' => 'string',
        ]);

        $step = QuestStep::findOrFail($request->input('step_id'));
        $correctAnswers = $this->getCorrectAnswers($step);
        $submittedAnswers = array_combine(array_keys($correctAnswers), $request->input('answers'));

        $allCorrect = $this->areAnswersCorrect($correctAnswers, $submittedAnswers);
        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));

        if ($this->isLocked($stepCompletion)) {
            return response()->json([
                'is_correct' => false,
                'message' => 'Quiz is locked for 24 hours.',
            ]);
        }

        if ($allCorrect) {
            $this->completeStep($stepCompletion, $submittedAnswers);
            return response()->json([
                'is_correct' => true,
                'message' => 'All answers are correct, and the step is marked as completed.',
            ]);
        } else {
            $this->lockStep($stepCompletion, $submittedAnswers);
            // Check if the quest is completed
            $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

            return response()->json([
                'is_correct' => false,
                'message' => 'One or more answers are incorrect. Quiz locked for 24 hours.',
            ]);
        }
    }

    public function inputData(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'script_path' => 'required|string',
            'step_id' => 'required|integer',
            'inputs' => 'required|array',
        ]);

        $scriptApiUrl = env('SCRIPT_API_URL');
        $scriptPath = $request->input('script_path');
        $userId = Auth::id();

        $step = QuestStep::findOrFail($request->input('step_id'));
        try {
            //            $response = Http::post("{$scriptApiUrl}/{$scriptPath}", [
            //                'user_id' => $userId,
            //                'step_id' => $request->input('step_id'),
            //                'inputs' => $request->input('inputs'),
            //            ]);

            $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));

            if ($step->validation_type === 'manual') {
                $stepCompletion->status = 'pending';
            } else {
                //            if ($response->successful() && $response->json('result') === true) {
                //                $stepCompletion->status = 'completed';
                //            } else {
                //                $stepCompletion->status = 'rejected';
                //            }
            }

            $stepCompletion->proofs = json_encode($request->input('inputs'));
            $stepCompletion->save();

            // Check if the quest is completed
            $this->checkIfQuestCompleted($request->input('step_id'), $userId);

            return response()->json([
                'status' => $stepCompletion->status,
                'message' => 'Step status updated based on script API response.',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to communicate with the script API.',
            ], 500);
        }
    }

    public function videoWatched(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'script_path' => 'required|string',
            'step_id' => 'required|integer',
        ]);

        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));
        $stepCompletion->status = 'completed';
        $stepCompletion->save();

        // Check if the quest is completed
        $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => 'Video watched, step status updated.',
        ]);
    }

    public function connectWallet(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'script_path' => 'required|string',
            'step_id' => 'required|integer',
            'wallet_address' => 'required|string',
        ]);

        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));
        $stepCompletion->proofs = json_encode(['wallet_address' => $request->input('wallet_address')]);
        $stepCompletion->status = 'completed';
        $stepCompletion->save();

        // Check if the quest is completed
        $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => 'Wallet connected, step status updated.',
        ]);
    }

    private function findOrCreateStepCompletion($stepId)
    {
        return QuestStepCompletion::firstOrCreate(
            ['quest_step_id' => $stepId, 'user_id' => Auth::id()],
            ['status' => 'not_started']
        );
    }

    private function validatePreviewMode(Request $request)
    {
        $referer = $request->headers->get('referer');

        if (str_contains($referer, 'preview')) {
            abort(403, 'Preview mode active. Data will not be saved.');
        }
    }

    private function areAnswersCorrect($correctAnswers, $submittedAnswers)
    {
        foreach ($correctAnswers as $questionKey => $correctAnswerKey) {
            if (!isset($submittedAnswers[$questionKey]) || $submittedAnswers[$questionKey] !== $correctAnswerKey) {
                return false;
            }
        }
        return true;
    }

    private function isLocked($stepCompletion)
    {
        return $stepCompletion->locked_at && $stepCompletion->locked_at->addHours(24) > now();
    }

    private function completeStep($stepCompletion, $submittedAnswers)
    {
        $stepCompletion->status = 'completed';
        $stepCompletion->proofs = json_encode($submittedAnswers);
        $stepCompletion->locked_at = null;
        $stepCompletion->save();
    }

    private function lockStep($stepCompletion, $submittedAnswers)
    {
//        $stepCompletion->status = 'locked'; //there is no locked status? do we need it?
        $stepCompletion->proofs = json_encode($submittedAnswers);
        $stepCompletion->locked_at = now();
        $stepCompletion->save();
    }

    private function getCorrectAnswers($step)
    {
        $correctAnswers = [];
        foreach ($step->script_params as $param) {
            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                foreach ($param['attributes']['questions'] as $question) {
                    foreach ($question['attributes']['answers'] as $answer) {
                        if (isset($answer['attributes']['is_correct']) && $answer['attributes']['is_correct']) {
                            $correctAnswers[$question['key']] = $answer['key'];
                        }
                    }
                }
            }
        }
        return $correctAnswers;
    }

    private function checkIfQuestCompleted($questStepId, $userId)
    {
        $questStep = QuestStep::find($questStepId);
        $quest = $questStep->quest;

        $totalSteps = $quest->steps()->count();
        $completedSteps = $quest->steps()->whereHas('stepCompletions', function ($query) use ($userId) {
            $query->where('user_id', $userId)->where('status', 'completed');
        })->count();

        if ($totalSteps === $completedSteps) {
            //update MVP reputation score
            //send notification to user
//            QuestUserCompletion::firstOrCreate(
//                ['quest_id' => $quest->id, 'user_id' => $userId],
//                ['completed' => true]
//            );

        }
    }
}
