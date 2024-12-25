<?php

namespace App\Nova\Actions;

use App\Http\Controllers\RepScore\QuestController;
use App\Models\QuestStepCompletion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\KeyValue;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

class VerifyStep extends Action
{
    use InteractsWithQueue, Queueable;

    /**
     * The name of the action.
     */
    public $name = 'Verify Step';

    /**
     * Perform the action on the given models.
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $model) {
            switch ($fields->status) {
                case 'rejected':
                    $model->update(['status' => 'rejected']);
                    break;

                case 'completed':
                    $model->update(['status' => 'completed']);
                    (new QuestController())->checkIfQuestCompleted($model->quest_step_id, $model->user_id);
                    break;

                case 'lock':
                    $model->update([
                        'status' => 'not_started',
                        'locked_at' => now(),
                    ]);
                    break;

                default:
                    return Action::danger('Invalid status selected.');
            }
        }

        return Action::message('Step status updated successfully.');
    }


    public function fields(NovaRequest $request)
    {
        return [

            Select::make('Status', 'status')
                ->options([
                    'completed' => 'Mark as Completed',
                    'rejected' => 'Mark as Rejected',
                    'lock' => 'Lock Step',
                ])
                ->rules('required'),
        ];
    }
}
