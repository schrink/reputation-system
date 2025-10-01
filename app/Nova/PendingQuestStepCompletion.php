<?php

namespace App\Nova;

use App\Nova\Actions\VerifyStep;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\KeyValue;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Http\Requests\NovaRequest;

class PendingQuestStepCompletion extends Resource
{
    public static $model = \App\Models\QuestStepCompletion::class;

    public static $search = [
        'questStep.name', 'user.name'
    ];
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

            BelongsTo::make('Quest Step', 'questStep', QuestStep::class)
                ->displayUsing(function ($questStep) {
                    return $questStep ? $questStep->name : 'N/A';
                }),

            BelongsTo::make('User'),

            // Use KeyValue for JSON field
            KeyValue::make('Proofs', 'proofs')
                ->rules('json') // Ensures valid JSON format
                ->keyLabel('Key') // Label for the key column
                ->valueLabel('Value') // Label for the value column
                ->sortable()
                ->resolveUsing(function ($value) {
                    return !is_array($value) ? json_decode($value, true) : $value;  // Decode JSON for display
                })->readonly(),


            Select::make('Status')
                ->options([
                    'not_started' => 'Not Started',
                    'pending' => 'Pending',
                    'completed' => 'Completed',
                    'rejected' => 'Rejected',
                ])
                ->rules('required')
                ->displayUsingLabels(),
            DateTime::make('Locked At'),
            DateTime::make('Created At'),
            DateTime::make('Updated At'),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return [
            VerifyStep::make()->showOnTableRow(),
        ];
    }
}
