<?php

namespace App\Nova;

use Illuminate\Http\Request;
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

            BelongsTo::make('Quest Step'),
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

            Textarea::make('Proofs')->readonly(),
//            Flexible::make('Proofs')
//                ->addLayout('Proof', 'proof', [
//                    Text::make('Identifier')
//                        ->rules('required', 'max:255')
//                        ->help('Enter the type of proof, e.g., Wallet Address, Transaction ID, Social Media URL, etc.'),
//
//                    Text::make('Value')
//                        ->rules('required', 'max:255')
//                        ->help('Enter the value for this identifier, e.g., the actual wallet address, transaction ID, or URL.'),
//                ])
//                ->button('Add Proof')
//                ->rules('nullable'),



            Boolean::make('Completed')
        ];
    }
}
