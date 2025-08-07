<?php

namespace App\Nova\Actions;

use App\Jobs\GenerateQuestJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Http\Requests\NovaRequest;

class GenerateDailyQuest extends Action implements ShouldQueue
{
    use Queueable;

    public $name = 'Generate Daily Quest';
    public $standalone = false;
    public $showOnIndex = true;
    public $showOnDetail = true;

    /**
     * Perform the action on the given models.
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        try {
            // Build command arguments
            $arguments = [];
            
            if ($fields->template) {
                $arguments['--template'] = $fields->template;
            }
            
            if ($fields->difficulty) {
                $arguments['--difficulty'] = $fields->difficulty;
            }
            
            if ($fields->points) {
                $arguments['--points'] = $fields->points;
            }
            
            if ($fields->theme) {
                $arguments['--theme'] = $fields->theme;
            }
            
            if ($fields->text) {
                $arguments['--text'] = true;
            }
            
            if ($fields->badge) {
                $arguments['--badge'] = true;
            }
            
            if ($fields->cover) {
                $arguments['--cover'] = true;
            }
            
            if ($fields->preview) {
                $arguments['--preview'] = true;
            }
            
            if ($fields->force) {
                $arguments['--force'] = true;
            }

            // Ensure at least one generation mode is selected
            if (!$fields->text && !$fields->badge && !$fields->cover) {
                $arguments['--text'] = true; // Default to text mode
            }

            // Log for debugging
            \Log::info('Nova Action: Dispatching quest generation job', $arguments);

            // Dispatch the job to the queue
            GenerateQuestJob::dispatch($arguments);

            return Action::message('🚀 Quest generation job has been queued! Check logs for progress updates.');

        } catch (\Exception $e) {
            \Log::error('Nova Action: Exception occurred while dispatching job', ['error' => $e->getMessage()]);
            return Action::danger('❌ Error: ' . $e->getMessage());
        }
    }

    /**
     * Get the fields available on the action.
     */
    public function fields(NovaRequest $request)
    {
        return [
            Select::make('Template')
                ->options([
                    'wallet' => 'Wallet',
                    'staking' => 'Staking',
                    'social' => 'Social',
                    'technical' => 'Technical',
                    'general' => 'General'
                ])
                ->help('Quest template type (optional - will auto-select if not specified)')
                ->nullable(),

            Select::make('Difficulty')
                ->options([
                    '1' => 'Level 1 (Easy)',
                    '2' => 'Level 2 (Medium-Easy)',
                    '3' => 'Level 3 (Medium)',
                    '4' => 'Level 4 (Hard)',
                    '5' => 'Level 5 (Expert)'
                ])
                ->help('Quest difficulty level (optional - will auto-select if not specified)')
                ->nullable(),

            Select::make('Points')
                ->options([
                    '50' => '50 Points',
                    '100' => '100 Points',
                    '300' => '300 Points',
                    '500' => '500 Points',
                    '1000' => '1000 Points',
                    '1500' => '1500 Points'
                ])
                ->help('Quest reward points (optional - will auto-calculate if not specified)')
                ->nullable(),

            Text::make('Theme')
                ->help('Custom theme for the quest (optional)')
                ->nullable(),

            Boolean::make('Text Enhancement', 'text')
                ->default(true)
                ->help('Generate enhanced text content with AI'),

            Boolean::make('Badge Enhancement', 'badge')
                ->default(true)
                ->help('Generate smart badge composition'),

            Boolean::make('Cover Image', 'cover')
                ->default(false)
                ->help('Generate AI cover image'),

            Boolean::make('Preview Mode', 'preview')
                ->default(true)
                ->help('Generate quest in preview mode without saving'),

            Boolean::make('Force Generation', 'force')
                ->default(false)
                ->help('Force generation even if quest already exists for today'),
        ];
    }
} 