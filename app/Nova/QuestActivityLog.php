<?php
namespace App\Nova;

use App\Nova\Quest;
use App\Nova\User;
use App\Nova\ReputationScoreCategory;
use App\Nova\QuestActivity;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\BelongsTo;
use Illuminate\Http\Request;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestActivityLog extends Resource
{
    public static $model = \App\Models\QuestActivityLog::class;

      public static function label()
    {
        return "Score Logs";
    }
    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),
            BelongsTo::make('User', 'user', User::class),
            BelongsTo::make('Quest', 'quest', Quest::class),
            BelongsTo::make('Reputation Score Category', 'category', ReputationScoreCategory::class),
            BelongsTo::make('Activity', 'activity', QuestActivity::class),
            Number::make('Points')->step(1)->sortable(),
            Number::make('Total Points')->step(1)->sortable(),
            Number::make('Score')->step(0.00000001)->sortable(),
            Number::make('Weighted Score')->step(0.00000001)->sortable(),
            Text::make('Sent to API', 'sent_to_api_at')->onlyOnDetail(),
        ];
    }
}
