<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Support\Jalali;
use Illuminate\Http\Request;

/**
 * Full task payload for the task modal (view/edit mode).
 *
 * @mixin Task
 */
class TaskDetailResource extends TaskResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::toArray($request), [
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'completed_by' => $this->whenLoaded('completedBy', fn () => $this->completedBy?->name),
            'checklist' => $this->whenLoaded('checklistItems', fn () => $this->checklistItems->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'is_done' => $item->is_done,
                'position' => $item->position,
            ])),
            'comments' => $this->whenLoaded('comments', fn () => $this->comments->map(fn ($c) => [
                'id' => $c->id,
                'body' => $c->body,
                'reply_to_id' => $c->reply_to_id,
                'created_at_relative' => Jalali::relative($c->created_at),
                'user' => $c->user === null ? null : [
                    'id' => $c->user->id,
                    'name' => $c->user->name,
                    'initials' => $c->user->initials(),
                    'avatar_url' => $c->user->avatarUrl(),
                    'avatar_color' => $c->user->avatar_color,
                ],
            ])),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($a) => [
                'id' => $a->id,
                'original_name' => $a->original_name,
                'mime' => $a->mime,
                'size' => $a->size,
                'url' => route('attachments.download', $a->id),
            ])),
            'completers' => $this->whenLoaded('completers', fn () => $this->completers->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
            ])),
            'can' => $user === null ? [] : [
                'update' => $user->can('update', $this->resource),
                'delete' => $user->can('delete', $this->resource),
                'complete' => $this->resource->canBeCompletedBy($user),
            ],
        ]);
    }
}
