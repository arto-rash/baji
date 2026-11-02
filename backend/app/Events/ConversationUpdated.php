<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Only says "something changed". Clients then fetch the chat through the normal, authorised API. */
class ConversationUpdated implements ShouldBroadcastNow
{
    public function __construct(public Conversation $conversation) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation.'.$this->conversation->id),
            new PrivateChannel('consultant.'.$this->conversation->consultant_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'updated';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->conversation->id];
    }
}
