<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Illuminate\Support\Facades\Artisan;

class RevokeQuestCompletion extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Revoke Quest Completion';

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $completion) {
            if ($completion->revoked_at) {
                continue; // Skip already revoked
            }

            if (!$completion->completed) {
                continue; // Skip non-completed quests
            }

            $exitCode = Artisan::call('reputation:quest-revoke', [
                'user_id' => $completion->user_id,
                'quest_id' => $completion->quest_id,
				'--reason' => $fields->reason ?? 'Revoked by admin',
				'--confirmed' => true,
				'--no-interaction' => true,
            ]);

            if ($exitCode === 0) {
                $completion->refresh();
            }
        }

        return Action::message('Quest completion(s) have been revoked successfully.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Text::make('Reason', 'reason')
                ->required()
                ->placeholder('Enter reason for revocation...')
        ];
    }
}
