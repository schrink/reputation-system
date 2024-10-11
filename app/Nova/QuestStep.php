<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;

class QuestStep extends Resource
{
    public static $model = \App\Models\QuestStep::class;

    public static $title = 'name';

    public static function label()
    {
        return "Steps";
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Quest'),

            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Textarea::make('Description')->rules('nullable'),

            Text::make('Script Path', 'script_path')
                ->nullable()
                ->rules('nullable'),

            Flexible::make('Parameters', 'script_params')
                ->addLayout('Input Fields', 'input_fields', [
                    Textarea::make('Description')->rules('nullable')->fullWidth(),

                    Flexible::make('Fields', 'fields')
                        ->addLayout('Field', 'field', [
                            Text::make('Label')->fullWidth()
                                ->rules('required', 'max:255'),
                            Text::make('Key')
                                ->rules('required', 'max:255')->fullWidth(),
                        ])
                        ->fullWidth()
                        ->button('Add Input Field')
                ])
                ->addLayout('Quiz', 'quiz', [
                    Textarea::make('Description')->rules('nullable'),

                    Flexible::make('Questions', 'questions')
                        ->addLayout('Question', 'question', [
                            Text::make('Question Text')
                                ->rules('required', 'max:255')->fullWidth(),

                            Flexible::make('Answers', 'answers')
                                ->addLayout('Answer', 'answer', [
                                    Text::make('Answer Text')
                                        ->rules('required', 'max:255')->fullWidth(),

                                    Boolean::make('Is Correct')
                                ])
                                ->fullWidth()
                                ->button('Add Answer')
                        ])
                        ->fullWidth()
                        ->button('Add Question')
                ])
                ->button('Add Script Parameter')
                ->rules('nullable'),

            Media::make('Media File')->rules('nullable'), // Optional media field
        ];
    }
}
