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
        \Log::info('Broadcasting message of type: ' . $this->message->type);
        
        if ($this->message->type === 'direct') {
            // For direct messages, broadcast to both sender and receiver's private channels
            \Log::info('Broadcasting to private channels: ' . 'space.chat.' . $this->message->sender_id . ' and space.chat.' . $this->message->receiver_id);
            return [
                new PrivateChannel('space.chat.' . $this->message->sender_id),
                new PrivateChannel('space.chat.' . $this->message->receiver_id)
            ];
        }
        
        // For broadcast/system/achievement/hal8 messages, broadcast to public channel
        \Log::info('Broadcasting to public channel: space.chat.public');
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
            'original_content' => $this->message->original_content,
            'translated_content' => $this->message->translated_content,
            'type' => $this->message->type,
            'reply_to_id' => $this->message->reply_to_id,
            'reply_to' => $this->message->replyTo ? [
                'id' => $this->message->replyTo->id,
                'translated_content' => $this->message->replyTo->translated_content,
                'type' => $this->message->replyTo->type,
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