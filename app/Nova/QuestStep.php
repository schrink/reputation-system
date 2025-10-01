<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;
use Outl1ne\NovaSortable\Traits\HasSortableRows;
use Whitecube\NovaFlexibleContent\Flexible;
use Whitecube\NovaFlexibleContent\Layouts\Preset;
use ZiffMedia\NovaSelectPlus\SelectPlus;
use Laravel\Nova\Fields\Markdown;

class QuestStep extends Resource
{
    use HasSortableRows;

    public static $model = \App\Models\QuestStep::class;

    public static $title = 'name';

    public static function label()
    {
        return "Steps";
    }

    public static $search = [
        'id', 'quest.name', 'name', 'description', 'validation_type', 'script_path'
    ];

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Quest'),

            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Textarea::make('Description')->rules('nullable')
                ->help('Optional description of what it is and how to use it. It will not show in the interface (for internal use).'),

//            Text::make('Script Path', 'script_path')
//                ->nullable()
//                ->rules('nullable'),

            Select::make('Validation Type', 'validation_type')
                ->options([
                    'script' => 'Automatic',
                    'manual' => 'Manual',
                ])
                ->default('script')
                ->rules('required'),


            Select::make('Script', 'script_path')
                ->options(function () {
                    // Fetch options from the Verification Service API
                    try {
                        $response = Http::get(config('services.verification.base_url') . '/api/scripts');
                        if ($response->successful()) {
                            $scripts = $response->json();
                            //Log::info('Scripts fetched', $scripts);
                            // Assuming scripts are returned as an array of script names
                            $fetchedOptions = collect($scripts['scripts'])->mapWithKeys(function ($script) {
                                return [$script['name'] => ['label' => $script['name'], 'group' => $script['description']]];
                            })->toArray();
                        } else {
                            $fetchedOptions = [];
                        }
                    } catch (\Exception $e) {
                        $fetchedOptions = [];
                    }

                    // Hardcoded options
                    $hardcodedOptions = [
                        'developer_portal_account' => 'DevPortal Account',
                        'streak_verification' => 'Streak Verification',
                        'referral_verification' => 'Referral Verification',
                        'tweet_verification' => 'Tweet Verification',
                        'faucet_verification' => 'Faucet Verification',
                        'event_code_verifier' => 'Event Code Verifier',
                        'TelegramApiVerifier' => 'Telegram API Verifier',
//                        'dev_portal_email_verification' => 'DevPortal Email Verification',
                    ];

                    // Merge hardcoded options with fetched options
                    return array_merge($hardcodedOptions, $fetchedOptions);
                })
                ->searchable()
                ->displayUsingLabels()
                ->nullable()
                ->rules('nullable')
                ->dependsOn(['validation_type'], function (Select $field, NovaRequest $request, FormData $formData) {
                    if ($formData->validation_type === 'script') {
                        $field->show();
                    } else {
                        $field->hide();
                    }
                }),


            Flexible::make('Parameters', 'script_params')
                ->menu('flexible-search-menu',
                    [
                        'selectLabel' => 'Press enter to select',
                        // the property on the layout entry
                        'label' => 'title',
                        // 'top', 'bottom', 'auto'
                        'openDirection' => 'top',
                    ])
                ->preset(new class extends Preset {
                    public function handle(Flexible $field)
                    {
                        $field->addLayout('Social Login', 'social_login', [
                            Select::make('Provider')
                                ->options([
                                    'discord' => 'Discord',
                                    'telegram' => 'Telegram',
                                    'twitter' => 'X',
                                    'linkedin' => 'LinkedIn',
                                ])
                                ->rules('required'),
                            Code::make('Widget Code'),
                        ]);

                        $field->addLayout('Input Fields', 'input_fields', [


                            Flexible::make('Screens', 'screens')
                                ->addLayout('Screen', 'screen', [
                                    Textarea::make('Description')->rules('nullable')->fullWidth(),
                                    Flexible::make('', 'fields')
                                        ->addLayout('Field', 'field', [
                                            Text::make('Label')->fullWidth()
                                                ->rules('required', 'max:255'),
                                            Text::make('Key')
                                                ->rules('required', 'max:255')->fullWidth(),
                                            Select::make('Type')->options([
                                                'text' => 'Text',
                                                'textarea' => 'Textarea',
                                                'hidden' => 'Hidden',
                                                'file' => 'File',
                                                'image' => 'Image',
                                                'email' => 'Email',
                                                'code' => 'Code',
                                                'password' => 'Password',
//                                        'number' => 'Number',

                                            ])->rules('required')->default('text'),
                                        ])
                                        ->fullWidth()
                                        ->button('Add Input Field')
                                ])
                                ->fullWidth()
                                ->button('Add Screen')
                        ])->limit(1);

                        $field->addLayout('Quiz', 'quiz', [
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
                                        ->limit(4)
                                        ->fullWidth()
                                        ->button('Add Answer')
                                ])
                                ->fullWidth()
                                ->button('Add Question')
                        ]);

                        $field->addLayout('Interact with a post', 'interact_social', [
                            Textarea::make('Description')->rules('nullable')->fullWidth(),
                            Text::make('Post URL', 'post_url')
                                ->rules('required', 'url')->fullWidth(),
                            Code::make('Embed Code')
                                ->rules('nullable')
                                ->help('You can paste embed code here (e.g., YouTube, LinkedIn, X).')
                                ->hideFromIndex()->fullWidth(),
                        ]);

                        $field->addLayout('Watch Video', 'watch_video', [
                            Textarea::make('Description')->rules('nullable')->fullWidth(),
                            Text::make('Video URL', 'video_url')
                                ->rules('required', 'url')->fullWidth(),
                        ]);


                        $field->addLayout('Display Text', 'display_text', [
                            Trix::make('Description')->rules('nullable')->fullWidth(),
                            Textarea::make('Info')
                                ->rules('nullable')
                                ->help('Optional info message that will be displayed in an info box below the description')
                                ->fullWidth(),
                        ]);

                        $field->addLayout('Generate Code', 'generate_code', [
                            Trix::make('Description')->rules('nullable')->fullWidth(),
                        ]);

                        $field->addLayout('Connect EVM Wallet', 'connect_evm_wallet', [
                            Textarea::make('Description')->rules('nullable')->fullWidth(),
                        ]);

                        $field->addLayout('Connect UTXO Wallet', 'connect_utxo_wallet', [
                            Textarea::make('Description')->rules('nullable')->fullWidth(),
                        ]);

                        $field->addLayout('Execute Action', 'execute_action', [
                            Textarea::make('Description')->rules('nullable')->fullWidth(),
                            Text::make('Action Name', 'action_name')
                                ->rules('required', 'max:255')->fullWidth()->help('Will be on the button'),
                            Flexible::make('Parameters', 'parameters')
                                ->addLayout('Field', 'field', [
                                    Text::make('Key')->fullWidth()
                                        ->rules('required', 'max:255'),
                                    Text::make('Value')
                                        ->rules('required', 'max:255')->fullWidth(),
                                ])
                                ->fullWidth()
                                ->button('Add Parameter')
                        ]);


                    }
                })
                ->button('Add Widget Type')
                ->rules('nullable'),

            Media::make('Media File')->rules('nullable'), // Optional media field
        ];
    }

}
