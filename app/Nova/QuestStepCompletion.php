<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\KeyValue;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Actions\Action;
use App\Nova\Actions\ResolveAppeal;
use App\Nova\Filters\QuestCompletionUserFilter;
use App\Nova\Filters\StepCompletionQuestFilter;
use App\Nova\Filters\StepCompletionStatusFilter;
use App\Nova\Filters\StepCompletionCreatedFromFilter;
use App\Nova\Filters\StepCompletionCreatedToFilter;

class QuestStepCompletion extends Resource
{
    public static $model = \App\Models\QuestStepCompletion::class;

    public static $title = 'id';

    public static $search = [
        'id', 'status'
    ];

    public static $searchRelations = [
        'user' => ['id', 'name', 'afns', 'wallet_address'],
        'questStep' => ['name'],
    ];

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
            Text::make('Quest', 'quest_title')
                ->hideWhenCreating()->hideWhenUpdating(),

            BelongsTo::make('User'),

            Select::make('Status')
                ->options([
                    'not_started' => 'Not Started',
                    'pending' => 'Pending',
                    'completed' => 'Completed',
                    'rejected' => 'Rejected',
                ])
                ->rules('required')
                ->displayUsingLabels()
                ->sortable(),

            Boolean::make('Has Appeal')
                ->sortable()
                ->readonly(),

            Code::make('Appeal', 'proofs->appeal')
                ->json()
                ->onlyOnDetail(),

            DateTime::make('Locked At')->nullable(),

            Code::make('Proofs', 'proofs')
                ->json()
                ->onlyOnDetail(),

            DateTime::make('Created At')
                ->sortable()
                ->readonly(),

            DateTime::make('Updated At')
                ->sortable()
                ->readonly(),
        ];
    }

    public function actions(Request $request)
    {
        return [
            (new ResolveAppeal)
                ->confirmText('Are you sure you want to resolve this appeal?')
                ->confirmButtonText('Resolve Appeal')
                ->cancelButtonText('Cancel')
                ->showOnTableRow()
                ->canSee(function ($request) {
                    return $this->has_appeal &&
                        $this->proofs['appeal']['status'] === 'pending';
                }),
        ];
    }

    public function filters(Request $request)
    {
        return [
            new Filters\HasPendingAppeal,
            new QuestCompletionUserFilter(),
            new StepCompletionQuestFilter(),
            new StepCompletionStatusFilter(),
            new StepCompletionCreatedFromFilter(),
            new StepCompletionCreatedToFilter(),
        ];
    }
}
