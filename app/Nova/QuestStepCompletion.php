<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;

class QuestStepCompletion extends Resource
{
    public static $model = \App\Models\QuestStepCompletion::class;

    public static $title = 'id';

    public static function label()
    {
        return "Step Completions";
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Quest Step', 'questStep', QuestStep::class)
                ->displayUsing(function ($questStep) {
                    return $questStep ? $questStep->name : 'N/A';
                }),

            // Display Quest related to the Quest Step
            BelongsTo::make('Quest', 'quest', Quest::class)
                ->displayUsing(function ($quest) {
                    return $quest ? $quest->title : 'N/A';
                }),
            BelongsTo::make('User'),

            Select::make('Status')
                ->options([
                    'not_started' => 'Not Started',
                    'pending' => 'Pending',
                    'completed' => 'Completed',
                    'rejected' => 'Rejected',
                ])
                ->rules('required')
                ->displayUsingLabels(),

            DateTime::make('Locked At')->nullable(),

            Code::make('Proofs')->readonly()->json(),


        ];
    }
}
