<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Slack\SlackMessage;
use Illuminate\Notifications\Slack\BlockKit\Blocks\ContextBlock;
use Illuminate\Notifications\Slack\BlockKit\Blocks\SectionBlock;

class FaucetUsedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */

    private $address;
    private $amount;

    public function __construct($address, $amount)
    {
        $this->address = $address;
        $this->amount = $amount;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['slack'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return SlackMessage
     */

    public function toSlack(object $notifiable): SlackMessage
    {

        return (new SlackMessage)
            ->text('Faucet is used again!')
            ->headerBlock('Address')
            ->contextBlock(function (ContextBlock $block) {
                $block->text($this->address);
            })
            ->sectionBlock(function (SectionBlock $block) {
                $block->text('Amount');
                $block->field($this->amount)->markdown();
            })
            ->dividerBlock()
            ->sectionBlock(function (SectionBlock $block) {
                $block->text('Congratulations!');
            });
    }

    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
