<?php

namespace App\Http\Resources;

use App\Models\Message;
use App\Models\PollVote;
use App\Models\Task;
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
            'task' => $this->when($this->type === 'task' && $this->task_id !== null, fn () => [
                'id' => $this->task_id,
                'title' => Task::withoutGlobalScope('workspace')->whereKey($this->task_id)->value('title'),
                'is_completed' => Task::withoutGlobalScope('workspace')->whereKey($this->task_id)->whereNotNull('completed_at')->exists(),
            ]),
            'poll' => $this->when($this->type === 'poll', function () use ($request) {
                $votes = PollVote::where('message_id', $this->id)->get();

                return [
                    'options' => collect($this->meta['options'] ?? [])->map(fn ($opt, $i) => [
                        'index' => $i,
                        'text' => $opt,
                        'votes' => $votes->where('option_index', $i)->count(),
                    ])->values(),
                    'total' => $votes->count(),
                    'my_vote' => $votes->firstWhere('user_id', $request->user()?->id)?->option_index,
                ];
            }),
            'user' => $this->user === null ? null : [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'initials' => $this->user->initials(),
                'avatar_url' => $this->user->avatarUrl(),
                'avatar_color' => $this->user->avatar_color,
            ],
        ];
    }
}
