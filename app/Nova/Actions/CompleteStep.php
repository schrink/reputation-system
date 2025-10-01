<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;

class CompleteStep extends Action
{
    use InteractsWithQueue, Queueable;

    public function handle(ActionFields $fields, Collection $models)
    {
        $stateMachine = new QuestStateMachine(new ReputationCalculator());

        foreach ($models as $model) {
            $proofs = $model->proofs ?? [];
            if (!empty($fields->admin_note)) {
                $proofs['admin_note'] = $fields->admin_note;
            }

            $stateMachine->moveToState(
                $model->quest_step_id,
                $model->user_id,
                'completed',
                $proofs
            );
        }

        return Action::message('Step(s) marked as completed and workflow triggered.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make('Admin Note', 'admin_note')
                ->help('Optional note to attach to proofs')
                ->nullable(),
        ];
    }
}


