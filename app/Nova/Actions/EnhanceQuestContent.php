<?php

namespace App\Nova\Actions;

use App\Jobs\EnhanceQuestContentJob;
use App\Models\Quest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class EnhanceQuestContent extends Action implements ShouldQueue
{
    use Queueable;

    public $name = 'Enhance Quest Content';

    /**
     * Perform the action on the given models.
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        try {
            // Filter only Quest models
            $questIds = $models->filter(function ($model) {
                return $model instanceof Quest;
            })->pluck('id')->toArray();

            if (empty($questIds)) {
                return Action::danger('❌ No valid quests selected for enhancement.');
            }

            $context = [
                'ecosystem_context' => $fields->ecosystem_context ?: 'Apex Fusion reputation ecosystem',
                'target_audience' => $fields->target_audience ?: 'blockchain enthusiasts and developers',
                'narrative_theme' => $fields->narrative_theme ?: 'achievement and growth',
                'enhance_descriptions' => $fields->enhance_descriptions,
                'enhance_names' => $fields->enhance_names,
                'enhance_badges' => $fields->enhance_badges
            ];

            \Log::info('Nova Action: Dispatching quest content enhancement job', [
                'quest_count' => count($questIds),
                'quest_ids' => $questIds,
                'context' => $context
            ]);

            // Dispatch the job to the queue
            EnhanceQuestContentJob::dispatch($questIds, $context);

            return Action::message('🚀 Quest content enhancement job has been queued for ' . count($questIds) . ' quest(s)! Check logs for progress updates.');

        } catch (\Exception $e) {
            \Log::error('Nova Action: Exception occurred while dispatching enhancement job', ['error' => $e->getMessage()]);
            return Action::danger('❌ Error: ' . $e->getMessage());
        }
    }

    /**
     * Get the fields available on the action.
     */
    public function fields(NovaRequest $request)
    {
        return [
            Text::make('Ecosystem Context')
                ->default('Apex Fusion reputation ecosystem')
                ->help('Context about the ecosystem for AI enhancement'),

            Text::make('Target Audience')
                ->default('blockchain enthusiasts and developers')
                ->help('Target audience for the content'),

            Text::make('Narrative Theme')
                ->default('achievement and growth')
                ->help('Narrative theme for content enhancement'),

            Boolean::make('Enhance Descriptions', 'enhance_descriptions')
                ->default(true)
                ->help('Enhance quest and step descriptions'),

            Boolean::make('Enhance Names', 'enhance_names')
                ->default(false)
                ->help('Enhance quest and step names'),

            Boolean::make('Enhance Badges', 'enhance_badges')
                ->default(true)
                ->help('Enhance badge names and descriptions'),
        ];
    }
} 