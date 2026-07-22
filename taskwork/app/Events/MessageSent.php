<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message, public array $payload) {}

    /**
     * Besides the conversation channel, ping every other participant's
     * private user channel so badges/toasts update app-wide live.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('conversation.'.$this->message->conversation_id)];

        $participantIds = $this->message->conversation
            ?->participants()->where('user_id', '!=', $this->message->user_id)->pluck('user_id') ?? collect();

        foreach ($participantIds as $userId) {
            $channels[] = new PrivateChannel('user.'.$userId);
        }

        return $channels;
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
