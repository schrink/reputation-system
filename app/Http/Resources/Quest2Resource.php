<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\BadgeElement;

class Quest2Resource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->name,
            'badge' => $this->formatBadgeData(),
            'labels' => $this->questLabels->map(fn($label) => [
                'name' => $label->name,
                'slug' => $label->slug
            ]),
            'status' => $this->getStatus(),
            'steps_count' => $this->steps_count ?? $this->steps()->count(),
            'activities' => $this->questActivities->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'points' => $a->pivot->weight,
                'reputation_score_category_id' => $a->reputationScoreCategory->id,
                'color_rgb' => $a->reputationScoreCategory->color_rgb
            ]),
            'created_at' => $this->created_at->diffForHumans(),
            'background' => $this->background_color,
            'completion' => $this->completionPercentage(),
            'is_new' => $this->created_at->gt(now()->subDays(7)),
            'is_soulbound' => $this->is_soulbound,
            'is_team_quest' => $this->is_team_quest,
            'dependencies' => $this->whenLoaded('dependencies', function() {
                return $this->dependencies->map(fn($dependency) => [
                    'id' => $dependency->id,
                    'title' => $dependency->name,
                    'badge' => [
                        'image_urls' => [
                            'small' => $dependency->getFirstMedia('badge') ? $dependency->getFirstMedia('badge')->getUrl('small') : null,
                            'medium' => $dependency->getFirstMedia('badge') ? $dependency->getFirstMedia('badge')->getUrl('medium') : null,
                            'large' => $dependency->getFirstMedia('badge') ? $dependency->getFirstMedia('badge')->getUrl('large') : null,
                        ]
                    ],
                    'status' => $this->getQuestStatus($dependency),
                ]);
            }),
            'dependent_quests' => $this->whenLoaded('dependentQuests', function() {
                return $this->dependentQuests->map(fn($dependentQuest) => [
                    'id' => $dependentQuest->id,
                    'title' => $dependentQuest->name,
                    'badge' => [
                        'image_urls' => [
                            'small' => $dependentQuest->getFirstMedia('badge') ? $dependentQuest->getFirstMedia('badge')->getUrl('small') : null,
                            'medium' => $dependentQuest->getFirstMedia('badge') ? $dependentQuest->getFirstMedia('badge')->getUrl('medium') : null,
                            'large' => $dependentQuest->getFirstMedia('badge') ? $dependentQuest->getFirstMedia('badge')->getUrl('large') : null,
                        ]
                    ],
                    'status' => $this->getQuestStatus($dependentQuest),
                ]);
            }),
        ];
    }

    protected function getStatus()
    {
        if ($this->userCompletions->isNotEmpty()) return 'completed';
        if ($this->steps->isEmpty()) return 'not_started';
        
        $hasAnyStepCompletion = $this->steps()->whereHas('stepCompletions', function($query) {
            $query->where('user_id', auth()->id());
        })->exists();
        return $hasAnyStepCompletion ? 'in_progress' : 'not_started';
    }

    protected function completionPercentage()
    {
        if (!$this->steps_count) return 0;
        return ($this->steps->filter(fn($s) => $s->completion)->count() / $this->steps_count * 100);
    }

    private function formatBadgeData()
    {
        $badgeData = $this->badge;
        if ($badgeData) {
            $badgeElements = BadgeElement::whereIn('id', [
                $badgeData['background_id'] ?? null,
                $badgeData['figure_id'] ?? null,
            ])->get()->keyBy('id');

            $badgeMedia = $this->getFirstMedia('badge');

            return [
                'background' => optional($badgeElements->get($badgeData['background_id']))->url,
                'figure' => optional($badgeElements->get($badgeData['figure_id']))->url,
                'figure_position' => (int)$badgeData['figure_position'],
                'text_scale' => (int)$badgeData['text_scale'],
                'text_glow_amount' => (int)$badgeData['text_glow_amount'],
                'figure_scale' => (int)$badgeData['figure_scale'],
                'text' => $badgeData['text'],
                'text_color' => $badgeData['text_color'],
                'text_glow_color' => $badgeData['text_glow_color'],
                'text_position' => $badgeData['text_position'],
                'image_urls' => [
                    'small' => $badgeMedia ? $badgeMedia->getUrl('small') : null,
                    'medium' => $badgeMedia ? $badgeMedia->getUrl('medium') : null,
                    'large' => $badgeMedia ? $badgeMedia->getUrl('large') : null,
                ],
            ];
        }

        return null;
    }

    protected function getQuestStatus($quest)
    {
        if ($quest->userCompletions && $quest->userCompletions->isNotEmpty()) return 'completed';
        if ($quest->steps && $quest->steps->isEmpty()) return 'not_started';
        
        // Since we can't directly call whereHas on a loaded relation collection
        // Let's check step completions manually
        $hasAnyStepCompletion = false;
        if ($quest->steps) {
            foreach ($quest->steps as $step) {
                if ($step->stepCompletions && $step->stepCompletions->where('user_id', auth()->id())->isNotEmpty()) {
                    $hasAnyStepCompletion = true;
                    break;
                }
            }
        }

        return $hasAnyStepCompletion ? 'in_progress' : 'not_started';
    }

    public static function collection($resource)
    {
        return parent::collection($resource)->additional([
            'links' => [
                'first' => $resource->url(1),
                'last' => $resource->url($resource->lastPage()),
                'prev' => $resource->previousPageUrl(),
                'next' => $resource->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $resource->currentPage(),
                'from' => $resource->firstItem(),
                'last_page' => $resource->lastPage(),
                'path' => $resource->path(),
                'per_page' => $resource->perPage(),
                'to' => $resource->lastItem(),
                'total' => $resource->total(),
            ],
        ]);
    }
}
