<?php

namespace App\Http\Resources;

use App\Models\Project;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'avatar_text' => $this->avatar_text,
            'description' => $this->description,
            'is_archived' => $this->is_archived,
            'my_tasks_total' => $this->when(
                isset($this->my_tasks_count),
                fn () => (int) $this->my_tasks_count,
            ),
            'my_tasks_done' => $this->when(
                isset($this->my_tasks_done_count),
                fn () => (int) $this->my_tasks_done_count,
            ),
            'tasks_total' => $this->whenCounted('tasks'),
            'tasks_done' => $this->when(
                isset($this->tasks_done_count),
                fn () => (int) $this->tasks_done_count,
            ),
            'weighted_percent' => $this->when(
                isset($this->tasks_weight_sum),
                fn () => ((int) $this->tasks_weight_sum) === 0
                    ? 0
                    : (int) round((((int) $this->tasks_done_weight_sum) / ((int) $this->tasks_weight_sum)) * 100),
            ),
            'last_done_relative' => $this->when(
                array_key_exists('last_done_at', $this->getAttributes()),
                fn () => Jalali::relative($this->last_done_at === null ? null : Carbon::parse($this->last_done_at)),
            ),
            'members' => $this->whenLoaded('members', fn () => $this->members->map(fn ($m) => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'role' => $m->role,
                'name' => $m->user?->name,
                'initials' => $m->user?->initials(),
                'avatar_url' => $m->user?->avatarUrl(),
                'avatar_color' => $m->user?->avatar_color,
            ])),
            'board_columns' => $this->whenLoaded('boardColumns', fn () => $this->boardColumns->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'color' => $c->color,
                'position' => $c->position,
                'is_default' => $c->is_default,
            ])),
        ];
    }
}
