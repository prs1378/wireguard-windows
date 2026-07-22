<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Row-level task payload for lists and board cards.
 *
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'has_description' => filled($this->description),
            'weight' => $this->weight,
            'priority' => $this->priority,
            'position' => $this->position,
            'project_id' => $this->project_id,
            'board_column_id' => $this->board_column_id,
            'creator_id' => $this->creator_id,
            'is_completed' => $this->isCompleted(),
            'is_delayed' => $this->isDelayed(),
            'days_delay' => $this->daysDelay(),
            'is_recurring' => $this->recurrence_id !== null,
            'start_date_jalali' => Jalali::date($this->start_date),
            'due_date_jalali' => Jalali::date($this->due_date),
            'due_is_today' => $this->due_date?->isToday() ?? false,
            'reminder_at_jalali' => Jalali::dateTime($this->reminder_at),
            'reminder_time' => Jalali::time($this->reminder_at),
            'reminder_is_today' => $this->reminder_at?->isToday() ?? false,
            'completed_at_relative' => Jalali::relative($this->completed_at),
            'start_date' => $this->start_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'reminder_at' => $this->reminder_at?->toIso8601String(),
            'project' => $this->whenLoaded('project', fn () => [
                'id' => $this->project->id,
                'name' => $this->project->name,
                'color' => $this->project->color,
            ]),
            'labels' => $this->whenLoaded('labels', fn () => $this->labels->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'color' => $l->color,
            ])),
            'completed_day_label' => $this->when(
                $this->completed_at !== null,
                fn () => Jalali::dayLabel($this->completed_at),
            ),
            'assignees' => $this->whenLoaded('assignees', fn () => $this->assignees->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'initials' => $u->initials(),
                'avatar_url' => $u->avatarUrl(),
                'avatar_color' => $u->avatar_color,
            ])),
            'checklist_total' => $this->whenCounted('checklistItems'),
            'checklist_done' => $this->when(
                isset($this->checklist_items_done_count),
                fn () => (int) $this->checklist_items_done_count,
            ),
            'comments_count' => $this->whenCounted('comments'),
            'attachments_count' => $this->whenCounted('attachments'),
            'last_comment' => $this->whenLoaded('comments', fn () => $this->comments->last() === null ? null : [
                'body' => str($this->comments->last()->body)->limit(80)->toString(),
                'author' => $this->comments->last()->user?->name,
            ]),
        ];
    }
}
