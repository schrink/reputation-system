<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\BadgeElement;

class QuestResource extends JsonResource
{

    protected $isPreview;

    public function __construct($resource, $isPreview = false)
    {
        parent::__construct($resource);
        $this->isPreview = $isPreview;
    }

    public function toArray($request)
    {
        $userId = $request->user()->id;

        return [
            'id' => $this->id,
            'title' => $this->name,
            'description' => $this->description,
            'completed' => $this->is_completed > 0 && !$this->hasRevokedCompletion($userId),
            'revoked' => $this->hasRevokedCompletion($userId),
            'can_retry' => $this->canRetryQuest($userId),
            'partner' => $this->partner ?? null,
            'badge' => $this->formatBadgeData(),
            'activities' => $this->formatActivities($userId),
            'steps' => $this->formatSteps($userId),
            'media_embed' => $this->media_embed,
            'media' => $this->whenLoaded('media', function () {
                return $this->media->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'name' => $media->name,
                        'file_name' => $media->file_name,
                        'collection_name' => $media->collection_name,
                        'mime_type' => $media->mime_type,
                        'original_url' => $media->getUrl(),
                        'size' => $media->size,
                        'custom_properties' => $media->custom_properties,
                    ];
                });
            }, []),
            'badge_type' => $this->badge_type,
            'badge_name' => $this->badge_name,
            'badge_description' => $this->badge_description,
            'badge_benefits' => $this->formatBadgeBenefits(),
            'is_team_quest' => $this->is_team_quest,
            'labels' => $this->whenLoaded('questLabels', function() {
                return $this->questLabels->map(fn($label) => [
                    'name' => $label->name,
                    'slug' => $label->slug
                ]);
            }, []),
            'created_at' => $this->created_at,
            'expires_at' => $this->expiry_date,
            'is_expired' => $this->expiry_date && $this->expiry_date->isPast(),
        ];
    }

    private function formatBadgeBenefits()
    {
        if (!$this->badge_benefits) {
            return [];
        }

        $benefits = $this->badge_benefits;
        return collect($benefits)->pluck('attributes.description')->values()->all();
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

    private function formatActivities($userId)
    {
        if (!$this->relationLoaded('questActivities')) {
            return [];
        }
        return $this->questActivities->map(function ($activity) use ($userId) {
            return [
                'id' => $activity->id,
                'name' => $activity->name,
                'points' => $activity->pivot->weight,
                'category' => [
                    'id' => $activity->reputationScoreCategory->id,
                    'name' => $activity->reputationScoreCategory->name,
//                    'description' => $activity->reputationScoreCategory->description,
//                    'identifier' => $activity->reputationScoreCategory->identifier,
                    'color' => $activity->reputationScoreCategory->color,
                    'color_rgb' => $activity->reputationScoreCategory->color_rgb,
                    'avatar' => $activity->reputationScoreCategory->avatar_urls,
//                    'weight' => $activity->reputationScoreCategory->weight,
                ],
            ];
        });
    }


    private function formatSteps($userId)
    {
        return $this->steps->map(function ($step) use ($userId) {
//            if ($this->isPreview) {
//                $status = 'not_started';
//                $isLocked = false;
//            } else {
                $completion = $step->stepCompletions->firstWhere('user_id', $userId);

                $status = 'not_started';
                $isLocked = false;
                $lockedAt = null;
                $hasAppeal = false;
                $proofs = [];
                if ($completion) {
                    $status = $completion->status;
                    if ($completion->locked_at && $completion->locked_at->diffInHours(now()) < 24) {
                        $status = 'locked';
                        $isLocked = true;
                    }
                    $lockedAt = $completion->locked_at;
                    $hasAppeal = $completion->has_appeal;
                    $proofs = $completion->proofs;
                }


//            }

                return [
                'step_id' => $step->id,
                'title' => $step->name,
                'description' => $step->description,
                'script_params' => $this->sanitizeScriptParams($step->script_params),
                'script_path' => $step->script_path,
                'has_appeal' => $hasAppeal,
                'proofs' => $proofs,
                'status' => $status,
                'locked' => $isLocked,
                    'lock_reason' => $isLocked ? ($proofs['comment'] ?? null) : null,
                'finished' => $status === 'completed',
                'locked_at' => $lockedAt,
            ];
        });
    }

    private function sanitizeScriptParams($scriptParams)
    {
        foreach ($scriptParams as &$param) {
            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                foreach ($param['attributes']['questions'] as &$question) {
                    foreach ($question['attributes']['answers'] as &$answer) {
                        unset($answer['attributes']['is_correct']);
                    }
                }
            }
        }
        return $scriptParams;
    }

    private function hasRevokedCompletion($userId)
    {
        return $this->userCompletions()
            ->where('user_id', $userId)
            ->where('completed', true)
            ->whereNotNull('revoked_at')
            ->exists();
    }

    private function canRetryQuest($userId)
    {
        return $this->userCompletions()
            ->where('user_id', $userId)
            ->where('completed', false)
            ->whereNotNull('revoked_at')
            ->exists();
    }
}
