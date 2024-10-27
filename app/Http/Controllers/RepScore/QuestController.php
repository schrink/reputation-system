<?php
namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\Quest;
use App\Models\BadgeElement;
use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuestController extends Controller
{
    // WEB Methods
    public function index()
    {
        $user = Auth::user();
        $userId = $user->id;
        $reputationScoreCategory = $user->getReputationCategoryData();

        $quests = $this->getQuests($userId);
        $badgeElements = $this->getBadgeElements($quests);
        $quests = $this->formatQuests($quests, $userId, $badgeElements);

        return Inertia::render('RepScore/Quests', [
            'title' => 'Quests',
            'reputationScoreCategory' => $reputationScoreCategory,
            'quests' => $quests,
        ]);
    }

    private function getQuests($userId)
    {
        return Quest::query()
            ->whereDoesntHave('userCompletions', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->with([
                'steps' => function ($query) use ($userId) {
                    $query->with(['stepCompletions' => function ($q) use ($userId) {
                        $q->where('user_id', $userId);
                    }]);
                },
                'questActivities.reputationScoreCategory',
            ])
            ->get();
    }

    private function getBadgeElements($quests)
    {
        $badgeElementIds = [];

        $quests->each(function ($quest) use (&$badgeElementIds) {
            if ($quest->badge) {
                $badgeElementIds[] = $quest->badge['background_id'] ?? null;
                $badgeElementIds[] = $quest->badge['figure_id'] ?? null;
            }
        });

        $badgeElementIds = array_filter(array_unique($badgeElementIds));
        return BadgeElement::whereIn('id', $badgeElementIds)->get()->keyBy('id');
    }

    private function formatQuests($quests, $userId, $badgeElements)
    {
        return $quests->flatMap(function ($quest) use ($userId, $badgeElements) {
            $isQuestFinished = $quest->steps->every(function ($step) {
                return $step->stepCompletions->isNotEmpty();
            });

            $badgeData = $this->formatBadgeData($quest->badge, $badgeElements);

            return $quest->questActivities->map(function ($activity) use ($quest, $isQuestFinished, $badgeData, $userId) {
                return [
                    'id' => $quest->id,
                    'title' => $quest->name,
                    'description' => $quest->description,
                    'points' => $activity->pivot->weight,
                    'activity_id' => $activity->id,
                    'activity_name' => $activity->name,
                    'badge' => $badgeData,
                    'category' => $this->formatCategoryData($activity->reputationScoreCategory),
                    'finished' => $isQuestFinished,
                    'steps' => $this->formatSteps($quest->steps, $userId),
                ];
            });
        });
    }

    private function formatBadgeData($badgeData, $badgeElements)
    {
        if ($badgeData) {
            $background = $badgeElements->get($badgeData['background_id']);
            $figure = $badgeElements->get($badgeData['figure_id']);

            $badgeData['background'] = $background ? $background->url : null;
            $badgeData['figure'] = $figure ? $figure->url : null;
            $badgeData['figure_position'] = (int)$badgeData['figure_position'];
            $badgeData['text_scale'] = (int)$badgeData['text_scale'];
            $badgeData['text_glow_amount'] = (int)$badgeData['text_glow_amount'];
            $badgeData['figure_scale'] = (int)$badgeData['figure_scale'];

            unset($badgeData['background_id'], $badgeData['figure_id']);
        }

        return $badgeData;
    }

    private function formatCategoryData($category)
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'description' => $category->description,
            'identifier' => $category->identifier,
            'color' => $category->color,
            'weight' => $category->weight,
        ];
    }

    private function formatSteps($steps, $userId)
    {
        return $steps->map(function ($step) use ($userId) {
            $completion = $step->stepCompletions->first();

            $status = 'not_started';
            $isLocked = false;

            if ($completion) {
                $status = $completion->status;
                if ($completion->locked_at && $completion->locked_at->diffInHours(now()) < 24) {
                    $status = 'locked';
                    $isLocked = true;
                }
            }

            $scriptParams = $this->sanitizeScriptParams($step->script_params);

            return [
                'step_id' => $step->id,
                'title' => $step->name,
                'description' => $step->description,
                'script_params' => $scriptParams,
                'status' => $status,
                'locked' => $isLocked,
                'finished' => $status === 'completed',
            ];
        });
    }

    private function sanitizeScriptParams($scriptParams)
    {
        foreach ($scriptParams as &$param) {
            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                foreach ($param['attributes']['questions'] as &$question) {
                    foreach ($question['attributes']['answers'] as &$answer) {
                        unset($answer['attributes']['is_correct']);
                    }
                }
            }
        }

        return $scriptParams;
    }

    // API Methods
    public function checkAnswer(Request $request)
    {
        $request->validate([
            'step_id' => 'required|integer',
            'answers' => 'required|array',
            'answers.*' => 'string',
        ]);

        $step = QuestStep::findOrFail($request->input('step_id'));

        $correctAnswers = [];
        foreach ($step->script_params as $param) {
            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                foreach ($param['attributes']['questions'] as $question) {
                    foreach ($question['attributes']['answers'] as $answer) {
                        if (isset($answer['attributes']['is_correct']) && $answer['attributes']['is_correct'] === true) {
                            $correctAnswers[$question['key']] = $answer['key'];
                        }
                    }
                }
            }
        }

        $submittedAnswers = array_combine(array_keys($correctAnswers), $request->input('answers'));
        $allCorrect = true;

        foreach ($correctAnswers as $questionKey => $correctAnswerKey) {
            if (!isset($submittedAnswers[$questionKey]) || $submittedAnswers[$questionKey] !== $correctAnswerKey) {
                $allCorrect = false;
                break;
            }
        }

        $userId = Auth::id();
        $stepCompletion = QuestStepCompletion::firstOrCreate(
            ['quest_step_id' => $request->input('step_id'), 'user_id' => $userId],
            ['status' => 'not_started']
        );

        if ($allCorrect) {
            $stepCompletion->status = 'completed';
            $stepCompletion->proofs = json_encode($submittedAnswers); // Save correct answers to proofs field
            $stepCompletion->locked_at = null; // Clear locked_at if previously set
            $stepCompletion->save();

            return response()->json([
                'is_correct' => true,
                'message' => 'All answers are correct, and the step is marked as completed.',
            ]);
        } else {
            // Lock the quiz for 24 hours
            $stepCompletion->locked_at = now();
            $stepCompletion->proofs = json_encode($submittedAnswers);
            $stepCompletion->save();

            return response()->json([
                'is_correct' => false,
                'message' => 'One or more answers are incorrect. Quiz locked for 24 hours.',
            ]);
        }
    }
}
