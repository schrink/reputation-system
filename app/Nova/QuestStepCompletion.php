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
use App\Nova\Actions\CompleteStep;
use App\Nova\Actions\RetryStepVerification;
use Laravel\Nova\Panel;
use App\Nova\Filters\QuestCompletionUserFilter;
use App\Nova\Filters\StepCompletionQuestFilter;
use App\Nova\Filters\StepCompletionStatusFilter;
use App\Nova\Filters\StepCompletionCreatedFromFilter;
use App\Nova\Filters\StepCompletionCreatedToFilter;
use App\Nova\Filters\StepCompletionLockFilter;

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
				->sortable()
				->hideFromIndex(),

			// Computed Status for index that shows "Locked" when lock is active
			Text::make('Status', function () {
				$lockedAt = $this->locked_at;
				if ($lockedAt && $lockedAt->gt(now()->subHours(24))) {
					return 'Locked';
				}
				switch ($this->status) {
					case 'not_started':
						return 'Not Started';
					case 'pending':
						return 'Pending';
					case 'completed':
						return 'Completed';
					case 'rejected':
						return 'Rejected';
					default:
						return ucfirst((string) $this->status);
				}
			})->onlyOnIndex(),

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

            new Panel('Debug', [
                Code::make('Retry Debug', 'proofs->retry_debug')->json()->onlyOnDetail(),
                Text::make('Detected Links', function () {
                    $urls = $this->extractUrlsFromProofs($this->proofs ?? []);
                    if (empty($urls)) {
                        return '-';
                    }
                    $anchors = array_map(function ($u) {
                        $clean = str_replace('\\/', '/', $u);
                        return '<a href="' . e($clean) . '" target="_blank">' . e($clean) . '</a>';
                    }, $urls);
                    return implode('<br>', $anchors);
                })->asHtml()->onlyOnDetail(),
            ]),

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
            (new CompleteStep)
                ->confirmText('Mark selected step(s) as Completed and trigger workflow?')
                ->confirmButtonText('Complete Step(s)')
                ->cancelButtonText('Cancel')
                ->showOnTableRow(),
            (new RetryStepVerification)
                ->confirmText('Run retry/verification utilities on selected step(s)?')
                ->confirmButtonText('Run Retry')
                ->cancelButtonText('Cancel')
                ->showOnTableRow(),
        ];
    }

    public function filters(Request $request)
    {
        return [
            new Filters\HasPendingAppeal,
            new QuestCompletionUserFilter(),
            new StepCompletionQuestFilter(),
            new StepCompletionStatusFilter(),
            new StepCompletionLockFilter(),
            new StepCompletionCreatedFromFilter(),
            new StepCompletionCreatedToFilter(),
        ];
    }

    protected function extractUrlsFromProofs($proofs): array
    {
        $collected = [];
        $walker = function ($value) use (&$walker, &$collected) {
            if (is_array($value)) {
                foreach ($value as $v) {
                    $walker($v);
                }
                return;
            }
            if (is_string($value)) {
                $clean = str_replace('\\/', '/', $value);
                if (preg_match_all('/https?:\/\/[^\s"<>]+/i', $clean, $matches)) {
                    foreach ($matches[0] as $url) {
                        $collected[] = $url;
                    }
                }
            }
        };
        $walker($proofs);
        return array_values(array_unique($collected));
    }
}
