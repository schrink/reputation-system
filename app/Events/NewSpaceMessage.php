<?php

namespace App\Events;

use App\Models\SpaceMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewSpaceMessage implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(SpaceMessage $message)
    {
        $this->message = $message;
    }

    public function broadcastOn()
    {
        if ($this->message->type === 'direct') {
            // For direct messages, broadcast to both sender and receiver's private channels
            return [
                new PrivateChannel('space.chat.' . $this->message->sender_id),
                new PrivateChannel('space.chat.' . $this->message->receiver_id)
            ];
        }
        
        // For broadcast/system/achievement messages, broadcast to public channel
        return [
            new Channel('space.chat.public')
        ];
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'sender' => [
                'id' => $this->message->sender->id,
                'name' => $this->message->sender->name,
                'avatar' => $this->message->sender->profile->avatar ?? null,
            ],
            'receiver' => $this->message->receiver ? [
                'id' => $this->message->receiver->id,
                'name' => $this->message->receiver->name,
                'avatar' => $this->message->receiver->profile->avatar ?? null,
            ] : null,
            'translated_content' => $this->message->translated_content,
            'type' => $this->message->type,
            'reply_to_id' => $this->message->reply_to_id,
            'reply_to' => $this->message->replyTo ? [
                'id' => $this->message->replyTo->id,
                'translated_content' => $this->message->replyTo->translated_content,
                'sender' => [
                    'id' => $this->message->replyTo->sender->id,
                    'name' => $this->message->replyTo->sender->name,
                ],
            ] : null,
            'created_at' => $this->message->created_at->toIso8601String()
        ];
    }

    public function broadcastAs()
    {
        return 'NewSpaceMessage';
    }
} 