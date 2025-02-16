<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class YouFollowNotification extends Notification
{
    use Queueable;

    public $followed;

    /**
     * Create a new notification instance.
     */
    public function __construct($followed)
    {
        $this->followed = $followed;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['broadcast', 'database'];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            "title" => "Following {$this->followed->name}",
            "message" => "Check out {$this->followed->name}'s profile and see what they are up to!",
            "ctaText" => "See Their Profile",
            "ctaUrl" => "/profile/{$this->followed->afns}",
            "unread" => true,
            "categoryId" => $this->followed->profile['preferredRole'],
            "score" => 1,
            "displayType" => "avatar", //avatar, image
            "imageUrl" => "", //custom url for image
            "imageType" => "success", // success, warning, error, info, reward
        ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
//        return (new MailMessage)
//            ->line('The introduction to the notification.')
//            ->action('Notification Action', url('/'))
//            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            "title" => "Following {$this->followed->name}",
            "message" => "Check out {$this->followed->name}'s profile and see what they are up to!",
            "ctaText" => "See Their Profile",
            "ctaUrl" => "/profile/{$this->followed->afns}",
            "unread" => true,
            "categoryId" => $this->followed->profile['preferredRole'],
            "score" => 1,
            "displayType" => "avatar", //avatar, image
            "imageUrl" => "", //custom url for image
            "imageType" => "success", // success, warning, error, info, reward
        ];
    }
}
