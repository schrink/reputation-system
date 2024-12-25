<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\KeyValue;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Http\Requests\NovaRequest;

class PendingQuestStepCompletion extends Resource
{
    public static $model = \App\Models\QuestStepCompletion::class;

    public static function indexQuery(NovaRequest $request, $query)
    {
        return $query->where('status', 'pending');
    }

    public static function label()
    {
        return 'Manual Verifications';
    }

    public static function singularLabel()
    {
        return 'Manual Verification';
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Quest Step ID', 'quest_step_id')
                ->sortable(),
            Text::make('Quest Completion ID', 'quest_completion_id')
                ->sortable(),
            Text::make('User ID', 'user_id')
                ->sortable(),

            // Use KeyValue for JSON field
            KeyValue::make('Proofs', 'proofs')
                ->rules('json') // Ensures valid JSON format
                ->keyLabel('Key') // Label for the key column
                ->valueLabel('Value') // Label for the value column
                ->sortable()
                ->resolveUsing(function ($value) {
                    return json_decode($value, true); // Decode JSON for display
                }),

            Text::make('Status'),
            DateTime::make('Locked At'),
            DateTime::make('Created At'),
            DateTime::make('Updated At'),
        ];
    }
}
