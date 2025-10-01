<?php

namespace App\Nova\Actions;

use App\Models\Quest;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Http\Requests\NovaRequest;

class RestoreOriginalQuest extends Action
{
    use Queueable;

    public $name = 'Restore Original Quest';

    /**
     * Perform the action on the given models.
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        try {
            $restored = 0;
            $errors = [];

            // Collect quest IDs
            $questIds = $models->filter(function ($model) {
                return $model instanceof Quest;
            })->pluck('id')->toArray();

            if (empty($questIds)) {
                return Action::danger('❌ No valid quests selected for restoration.');
            }

            // Build command arguments
            $arguments = [
                '--quest' => $questIds
            ];

            if ($fields->dry_run) {
                $arguments['--dry-run'] = true;
            }

            // Execute command using Artisan facade
            $exitCode = \Illuminate\Support\Facades\Artisan::call('reputation:quests-restore-original', $arguments);

            if ($exitCode === 0) {
                $message = $fields->dry_run ? 
                    "✅ Dry run completed for " . count($questIds) . " quest(s). Check logs for details." :
                    "✅ Successfully restored " . count($questIds) . " quest(s)!";
                return Action::message($message);
            } else {
                return Action::danger('❌ Command failed. Check logs for details.');
            }

        } catch (\Exception $e) {
            return Action::danger('❌ Error: ' . $e->getMessage());
        }
    }

    /**
     * Get the fields available on the action.
     */
    public function fields(NovaRequest $request)
    {
        return [
            Boolean::make('Dry Run', 'dry_run')
                ->default(false)
                ->help('Show what would be restored without making changes'),
        ];
    }
} 