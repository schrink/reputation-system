<?php

namespace App\Http\Controllers;

use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestController extends Controller
{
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
