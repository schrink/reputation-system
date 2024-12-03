<?php

namespace App\Nova\Actions;

use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Support\Collection;
use Lednerb\ActionButtonSelector\ShowAsButton;

class ToggleQuestStatus extends Action
{

    use ShowAsButton;
    /**
     * Dynamically set the action title based on the current status.
     *
     * @return string
     */
    public function name()
    {

        return 'Un/Publish';
    }

    /**
     * Execute the action to toggle the quest status.
     *
     * @param \Laravel\Nova\Fields\ActionFields $fields
     * @param \Illuminate\Support\Collection $models
     * @return mixed
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $model) {
            // Toggle status
            $newStatus = $model->status === 'published' ? 'draft' : 'published';
            $model->status = $newStatus;
            $model->save();
        }


        return Action::message(
            $models->count() === 1
                ? "Quest status changed to '{$newStatus}'!"
                : "Status of {$models->count()} quests updated!"
        );
    }
}
