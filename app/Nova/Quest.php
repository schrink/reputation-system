<?php

namespace App\Nova;


use Aiman\NestTool\NestTool;
use App\Nova\Actions\PreviewQuestAction;
use App\Nova\Actions\ToggleQuestStatus;
use Davidpiesse\NovaToggle\Toggle;
use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Hal8\Badgebuilder\Badgebuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use KirschbaumDevelopment\Nova\InlineSelect;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\HasMany;

use Laravel\Nova\Http\Requests\NovaRequest;
use Spatie\Image\Image;
use Illuminate\Support\Facades\Storage;

use Laravel\Nova\Panel;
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
                ->rules('required', 'max:255'),

            Textarea::make('Description')->rules('nullable'),

            Select::make('Status')->options([
                'draft' => 'Draft',
                'published' => 'Published',
            ])->displayUsingLabels()->default('draft')->hideFromIndex()->hideFromDetail(),


//            InlineSelect::make('Status', 'status')->options(function () {
//                return [
//                    'published' => 'Published',
//                    'draft' => 'Draft',
//                ];
//            })
//                ->inlineOnIndex()
//                ->inlineOnDetail()
//                ->enableOneStepOnIndex()
//                ->enableOneStepOnDetail()
//                ->sortable()
//                ->hideWhenCreating()
//                ->hideWhenUpdating(),
            SelectPlus::make('Labels', 'questLabels', QuestLabel::class)
                ->hideFromIndex()
                ->usingIndexLabel('name')
                ->usingDetailLabel('name'),

            SelectPlus::make('Dependencies', 'dependencies', Quest::class)
                ->usingIndexLabel('name')
                ->usingDetailLabel('name'),

            SelectPlus::make('Activities', 'questActivities', QuestActivity::class)
                ->usingIndexLabel('name')
                ->usingDetailLabel('name'),


            DateTime::make('Exp. Date', 'expiry_date')->rules('nullable'),

            Select::make('Badge Type', 'badge_type')
                ->options([
                    'badge' => 'Badge',
                    'nft' => 'NFT',
                    'soulbound' => 'Soulbound NFT',
                ])
                ->displayUsingLabels()
                ->default('badge')
                ->rules('nullable'),

            Badgebuilder::make('Badge')->rules('nullable'),


            new Panel('Quest Management', $this->questManagementFields()),

            HasMany::make('Quest Steps', 'steps', QuestStep::class),

            BelongsToMany::make('Quest Activity', 'questActivities', QuestActivity::class),

            BelongsToMany::make('Quests That Depend', 'dependentQuests', Quest::class)->help('Quests that must be completed before this quest can be started.'),

            Badge::make('Status')
                ->map([
                    'published' => 'success',
                    'draft' => 'danger',
                ])->hideWhenCreating()->hideWhenUpdating(),

            NestTool::make()
                ->usingModel(\App\Models\Quest::class)
//                ->slug('id') // Adjust if you have a different slug field
                ->orderColumn('order')
                ->parentColumn('parent_id')
                ->displayName('display_name') // Field to display in the hierarchy
                ->disable(false),


        ];
    }


    protected function questManagementFields()
    {
        return [
            //Number::make('Score')->required(),


            Text::make('YouTube Video', 'media_embed')->rules('nullable')
                ->displayUsing(function ($value) {

                    if (empty($value)) {
                        return '';
                    }
                    $youtubeId = $this->extractYouTubeId($value);
                    return '<iframe width="560" height="315" src="https://www.youtube.com/embed/' . $youtubeId . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                })->asHtml()->hideFromIndex(),

            Media::make('Media File', 'media_file')->rules('nullable')->help('Upload a video or image file for this quest.'), // Optional media field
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
        ];
    }

    public function filters(NovaRequest $request): array
    {
        return [
            Filters\StatusFilter::make()
        ];
    }
}
