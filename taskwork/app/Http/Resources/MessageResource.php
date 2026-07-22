<?php

namespace App\Http\Resources;

use App\Models\Message;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'type' => $this->type,
            'body' => $this->body,
            'meta' => $this->meta,
            'task_id' => $this->task_id,
            'reply_to_id' => $this->reply_to_id,
            'reply_excerpt' => $this->whenLoaded('replyTo', fn () => $this->replyTo === null ? null : [
                'id' => $this->replyTo->id,
                'body' => str($this->replyTo->body ?? '')->limit(60)->toString(),
                'author' => $this->replyTo->user?->name,
            ]),
            'time' => Jalali::time($this->created_at),
            'day_label' => Jalali::dayLabel($this->created_at),
            'date_key' => $this->created_at->toDateString(),
            'edited' => $this->edited_at !== null,
            'user' => $this->user === null ? null : [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'initials' => $this->user->initials(),
                'avatar_color' => $this->user->avatar_color,
            ],
        ];
    }
}
