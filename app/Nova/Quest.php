<?php

namespace App\Nova;


use Aiman\NestTool\NestTool;
use App\Nova\Actions\PreviewQuestAction;
use App\Nova\Actions\ToggleQuestStatus;
use App\Nova\Actions\GenerateDailyQuest;
use App\Nova\Actions\EnhanceQuestContent;
use App\Nova\Actions\RestoreOriginalQuest;
use App\Nova\Actions\TestAction;
use Davidpiesse\NovaToggle\Toggle;
use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Hal8\Badgebuilder\Badgebuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use KirschbaumDevelopment\Nova\InlineSelect;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\KeyValue;

use Laravel\Nova\Http\Requests\NovaRequest;
use Spatie\Image\Image;
use Illuminate\Support\Facades\Storage;

use Laravel\Nova\Panel;
use Whitecube\NovaFlexibleContent\Flexible;
use ZiffMedia\NovaSelectPlus\SelectPlus;


class Quest extends Resource
{
    public static $model = \App\Models\Quest::class;

    public static $title = 'name';

    public static $search = [
        'id', 'name', 'description',
    ];

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Name')
                ->sortable()
                ->updateRules('sometimes')
                ->rules('required', 'max:255')
                ->help('The name of the quest that will be displayed to users'),
                
            Select::make('Partner', 'partner_id')
                ->options(
                    \App\Models\Partner::pluck('name', 'id')
                )
                ->nullable()
                ->displayUsingLabels()
                ->searchable()
                ->help('To make this a partner quest - select the partner. Otherwise, leave this field empty.'),

            Textarea::make('Description')
                ->rules('nullable')
                ->help('Detailed description of what this quest entails')
                ->hideFromIndex(),

            BelongsTo::make('Quest Type', 'questType', QuestType::class)
                ->nullable()
                ->searchable()
                ->help('The category or type this quest belongs to (optional)')
                ->showOnIndex(),
            

            Boolean::make('Team Quest', 'is_team_quest')
                ->default(false)
                ->help('Enable if this quest requires team collaboration')
                ->showOnIndex(),

            Boolean::make('Legacy Quest', 'legacy_quest')
                ->default(false)
                ->help('Indicates if this is a legacy quest from the old system')
                ->showOnIndex(),

            Badge::make('Status')
                ->map([
                    'published' => 'success',
                    'draft' => 'danger',
                ])
                ->showOnIndex(),

            Select::make('Status', 'status')
                ->options([
                    'draft' => 'Draft',
                    'published' => 'Published',
                ])
                ->displayUsingLabels()
                ->default('draft')
                ->help('Current publication status of the quest')
                ->hideFromIndex()
                ->hideFromDetail(),

            DateTime::make('Exp. Date', 'expiry_date')
                ->rules('nullable')
                ->help('Optional expiration date for this quest')
                ->showOnIndex(),

            SelectPlus::make('Labels', 'questLabels', QuestLabel::class)
                ->hideFromIndex()
                ->usingIndexLabel('name')
                ->usingDetailLabel('name')
                ->help('Tags or labels to categorize this quest'),

            SelectPlus::make('Dependencies', 'dependencies', Quest::class)
                ->usingIndexLabel('name')
                ->usingDetailLabel('name')
                ->help('Other quests that must be completed before this one becomes available')
                ->hideFromIndex(),

            SelectPlus::make('Activities', 'questActivities', QuestActivity::class)
                ->usingIndexLabel('name')
                ->usingDetailLabel('name')
                ->help('Activities associated with this quest')
                ->hideFromIndex(),

            new Panel('Badge Information', [
                Text::make('Badge Name')
                    ->rules('nullable', 'max:255')
                    ->help('Name of the badge that will be awarded')
                    ->hideFromIndex(),

                Textarea::make('Badge Description')
                    ->rules('nullable')
                    ->help('Description of the badge and its significance')
                    ->hideFromIndex(),


                Flexible::make('Badge Benefits')
                    ->addLayout('Benefit', 'benefit', [
                        Text::make('Description')
                            ->rules('required'),
                    ])
                    ->button('Add Benefit')
                    ->help('List of benefits associated with earning this badge')
                    ->hideFromIndex(),

                Select::make('Badge Type')
                    ->options([
                        'badge' => 'Badge',
                        'nft' => 'NFT',
                        'soulbound' => 'Soulbound NFT',
                    ])
                    ->displayUsingLabels()
                    ->default('badge')
                    ->rules('nullable')
                    ->help('Type of badge to be awarded')
                    ->showOnIndex(),

                Badgebuilder::make('Badge')
                    ->rules('nullable')
                    ->help('Design the visual appearance of the badge'),

                Media::make('Badge Image', 'badge')
                    ->help('AI-generated or manually uploaded badge image')
                    ->hideFromIndex(),
            ]),

            new Panel('AI Generated Content', [
                Media::make('Cover Image', 'cover')
                    ->help('AI-generated quest cover image (landscape format)')
                    ->hideFromIndex(),

                Text::make('Enhanced Title', 'ai_enhanced_title')
                    ->readonly()
                    ->help('AI-enhanced quest title (from cache)')
                    ->hideFromIndex()
                    ->resolveUsing(function ($value, $resource) {
                        $enhancements = cache()->get("quest_enhancements_{$resource->id}", []);
                        return $enhancements['enhanced_title'] ?? 'Not generated';
                    }),

                Text::make('Enhanced Description', 'ai_enhanced_description')
                    ->readonly() 
                    ->help('AI-enhanced quest description (from cache)')
                    ->hideFromIndex()
                    ->resolveUsing(function ($value, $resource) {
                        $enhancements = cache()->get("quest_enhancements_{$resource->id}", []);
                        $description = $enhancements['narrative_description'] ?? 'Not generated';
                        return strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                    }),

                Boolean::make('Has AI Enhancements', 'has_ai_content')
                    ->readonly()
                    ->help('Indicates if this quest has AI-generated content')
                    ->hideFromIndex()
                    ->resolveUsing(function ($value, $resource) {
                        return cache()->has("quest_enhancements_{$resource->id}");
                    }),
            ]),

            new Panel('Quest Management', $this->questManagementFields()),

            HasMany::make('Quest Steps', 'steps', QuestStep::class),

            BelongsToMany::make('Quest Activity', 'questActivities', QuestActivity::class)
                ->help('Activities that are part of this quest'),

            BelongsToMany::make('Quests That Depend', 'dependentQuests', Quest::class)
                ->help('Quests that require this quest to be completed first'),

//            NestTool::make()
//                ->usingModel(\App\Models\Quest::class)
//                ->orderColumn('order')
//                ->parentColumn('parent_id')
//                ->displayName('display_name')
//                ->disable(false),
        ];
    }

    protected function questManagementFields()
    {
        return [
            Text::make('YouTube Video', 'media_embed')
                ->rules('nullable')
                ->help('YouTube video URL or ID for quest demonstration/explanation')
                ->displayUsing(function ($value) {
                    if (empty($value)) {
                        return '';
                    }
                    $youtubeId = $this->extractYouTubeId($value);
                    return '<iframe width="560" height="315" src="https://www.youtube.com/embed/' . $youtubeId . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                })
                ->asHtml()
                ->hideFromIndex(),

            Media::make('Media File', 'media_file')
                ->rules('nullable')
                ->help('Upload additional media files (images/videos) related to this quest'),
        ];
    }

    function extractYouTubeId($url)
    {
        preg_match('/[\\?\\&]v=([^\\?\\&]+)/', $url, $matches);
        return $matches[1] ?? $url;
    }

    public function actions(NovaRequest $request)
    {
        return [
            new PreviewQuestAction,
            ToggleQuestStatus::make()->showOnTableRow(),
            new GenerateDailyQuest(),
            new EnhanceQuestContent(),
            new RestoreOriginalQuest(),
            new TestAction(),
        ];
    }

    public function filters(NovaRequest $request): array
    {
        return [
            Filters\StatusFilter::make()
        ];
    }
}
