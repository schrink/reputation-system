<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\QuestStep;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Verifies quiz answers. If correct, marks step completed via QuestStateMachine.
 * If not correct, marks step locked for 24h. Proof includes detailed results
 * so the user can see where mistakes occurred.
 */
class QuizVerifier implements Verifier
{
    protected QuestStateMachine $questStateMachine;

    public function __construct(QuestStateMachine $questStateMachine)
    {
        $this->questStateMachine = $questStateMachine;
    }

    public function verify(int $stepId, array $inputs): VerificationResult
    {
        $validator = Validator::make($inputs, [
            'answers'   => 'required|array',
            'answers.*' => 'string',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $step = QuestStep::findOrFail($stepId);

        //TODO: If locked just show the user the proof and the message so that user can see what he did wrong
        if ($this->questStateMachine->isLocked($step->id, Auth::id())) {
            return new VerificationResult(
                success: false,
                status:  'locked',
                proof:   $this->questStateMachine->getProof($step->id, Auth::id()),
                message: 'Step is locked for 24 hours.'
            );
        }
        // Extract correct answers from step->script_params
        $correctAnswers = $this->extractCorrectAnswers($step);

        // Build a detailed result array (which questions were correct/incorrect)
        $details = $this->buildDetailedResults($correctAnswers, $inputs['answers']);

        // Check if all are correct
        $allCorrect = collect($details)->every(fn($res) => $res['isCorrect'] === true);

        if ($allCorrect) {
            Log::info('QuizVerifier: all answers are correct', [
                'stepId' => $step->id,
                'userId' => Auth::id(),
                'details' => $details,
            ]);
            // Move to 'completed' state
            $this->questStateMachine->moveToState(
                stepId:   $step->id,
                userId:   Auth::id(),
                newStatus: 'completed',
                proofs:   $details
            );

            return new VerificationResult(
                success: true,
                status:  'completed',
                proof:   $details,
                message: 'All answers are correct. Step completed.'
            );
        } else {
            // Move to 'locked' state for 24h
            $this->questStateMachine->moveToState(
                stepId:   $step->id,
                userId:   Auth::id(),
                newStatus: 'locked',
                proofs:   $details
            );

            return new VerificationResult(
                success: false,
                status:  'locked',
                proof:   $details,
                message: 'Some answers are incorrect. Step is locked for 24 hours.'
            );
        }
    }

    /**
     * Extracts correct answers from quiz data inside script_params.
     */
    protected function extractCorrectAnswers(QuestStep $step): array
    {
        $correct = [];

        if (!empty($step->script_params)) {
            foreach ($step->script_params as $param) {
                if (($param['layout'] ?? null) === 'quiz') {
                    $questions = $param['attributes']['questions'] ?? [];
                    foreach ($questions as $q) {
                        if (!empty($q['attributes']['answers'])) {
                            $questionKey = $q['key'] ?? null;
                            foreach ($q['attributes']['answers'] as $ans) {
                                if (!empty($ans['attributes']['is_correct'])) {
                                    $correct[$questionKey] = $ans['key'] ?? null;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $correct;
    }

    /**
     * Compares submitted answers to correct answers and builds a
     * results array: [questionKey => [userAnswer, correctAnswer, isCorrect]].
     */
    protected function buildDetailedResults(array $correctAnswers, array $submittedAnswers): array
    {
        $details = [];

        $correctKeys = array_keys($correctAnswers);

        // Align submittedAnswers with correct answers by questionKey
        // This assumes user-submitted answers array is in the same order as $correctAnswers
        // If not, a different approach is needed.
        if (count($correctKeys) === count($submittedAnswers)) {
            $submittedMap = array_combine($correctKeys, $submittedAnswers);
        } else {
            $submittedMap = [];
            $i = 0;
            foreach ($correctKeys as $ck) {
                $submittedMap[$ck] = $submittedAnswers[$i] ?? null;
                $i++;
            }
        }

        foreach ($correctAnswers as $qKey => $corr) {
            $userAns = $submittedMap[$qKey] ?? null;
            $isCorrect = ($userAns === $corr);

            $details[$qKey] = [
                'userAnswer'    => $userAns,
                'correctAnswer' => $corr,
                'isCorrect'     => $isCorrect,
            ];
        }

        return $details;
    }
}
