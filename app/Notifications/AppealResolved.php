<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use App\Models\QuestStepCompletion;

class AppealResolved extends Notification
{
    use Queueable;

    protected $questStepCompletion;
    protected $isApproved;
    protected $response;

    public function __construct(QuestStepCompletion $questStepCompletion, bool $isApproved, string $response)
    {
        $this->questStepCompletion = $questStepCompletion;
        $this->isApproved = $isApproved;
        $this->response = $response;
    }

    public function via(object $notifiable): array
    {
        return ['broadcast', 'database'];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage($this->getNotificationData());
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->getNotificationData();
    }

    private function getNotificationData(): array
    {
        $questId = $this->questStepCompletion->questStep->quest_id;
        $questName = $this->questStepCompletion->questStep->quest->name;
        
        return [
            "title" => "Appeal Decision",
            "message" => $this->isApproved 
                ? "Your appeal for '{$questName}' has been approved! You can now retry the quest step." 
                : "Your appeal for '{$questName}' has been rejected.",
            "ctaText" => "View Quest",
            "ctaUrl" => "/quests/{$questId}",
            "unread" => true,
            "categoryId" => $this->questStepCompletion->user->profile['preferredRole'],
            "score" => 0,
            "displayType" => "image",
            "imageUrl" => "",
            "imageType" => $this->isApproved ? "success" : "error",
            "admin_response" => $this->response,
            "quest_step_id" => $this->questStepCompletion->quest_step_id,
            "type" => "appeal_resolved",
            "status" => $this->isApproved ? "approved" : "rejected"
        ];
    }
} 