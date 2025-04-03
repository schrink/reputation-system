<?php

namespace App\Nova\Actions;

use App\Http\Controllers\RepScore\QuestController;
use App\Models\QuestStepCompletion;
use App\Models\QuestUserCompletion;
use App\Notifications\PendingStepVerificationNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\KeyValue;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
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
                    $model->user->notify(new PendingStepVerificationNotification($model, false, $fields->response ?? 'Your step submission was rejected.'));
                    break;

                case 'completed':
                    $model->update(['status' => 'completed']);
                    $questController = new QuestController();
                    $questController->checkIfQuestCompleted($model->quest_step_id, $model->user_id);
                    $model->user->notify(new PendingStepVerificationNotification($model, true, $fields->response ?? 'Your step submission was approved!'));
                    break;

                case 'lock':
                    $model->update([
                        'status' => 'not_started',
                        'locked_at' => now(),
                    ]);
                    $model->user->notify(new PendingStepVerificationNotification($model, false, $fields->response ?? 'Your step has been locked.'));
                    break;

                default:
                    return Action::danger('Invalid status selected.');
            }
        }

        return Action::message('Step status updated successfully.');
    }

    /**
     * Get the fields available on the action.
     */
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

            Text::make('Response', 'response')
                ->help('Optional message to send to the user')
                ->nullable(),
        ];
    }
}
