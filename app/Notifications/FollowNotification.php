<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FollowNotification extends Notification
{
    use Queueable;

    public $follower;

    /**
     * Create a new notification instance.
     */
    public function __construct( $follower)
    {
        $this->follower = $follower;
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
            "title" => "New Follower Alert!",
            "message" => "{$this->follower->name} is now following you! Show them what you are made of by completing more challenges!",
            "ctaText" => "View Profile",
            "ctaUrl" => "/profile/{$this->follower->afns}",
            "unread" => true,
            "categoryId" => $this->follower->profile['preferredRole'],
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
            "title" => "New Follower Alert!",
            "message" => "{$this->follower->name} is now following you! Show them what you are made of by completing more challenges!",
            "ctaText" => "View Profile",
            "ctaUrl" => "/profile/{$this->follower->afns}",
            "unread" => true,
            "categoryId" => $this->follower->profile['preferredRole'],
            "score" => 1,
            "displayType" => "avatar", //avatar, image
            "imageUrl" => "", //custom url for image
            "imageType" => "success", // success, warning, error, info, reward
        ];
    }
}
