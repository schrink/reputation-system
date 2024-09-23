<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;

class QuestStepCompletion extends Resource
{
    public static $model = \App\Models\QuestStepCompletion::class;

    public static $title = 'id';

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Quest Step'),


            Flexible::make('Proofs')
                ->addLayout('Proof', 'proof', [
                    Text::make('Identifier')
                        ->rules('required', 'max:255')
                        ->help('Enter the type of proof, e.g., Wallet Address, Transaction ID, Social Media URL, etc.'),

                    Text::make('Value')
                        ->rules('required', 'max:255')
                        ->help('Enter the value for this identifier, e.g., the actual wallet address, transaction ID, or URL.'),
                ])
                ->button('Add Proof')
                ->rules('nullable'),

            BelongsTo::make('Quest User Completion'),

            Boolean::make('Completed')
        ];
    }
}
