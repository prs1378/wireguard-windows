<?php

namespace App\Http\Resources;

use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Project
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
            'tasks_total' => $this->whenCounted('tasks'),
            'tasks_done' => $this->when(
                isset($this->tasks_done_count),
                fn () => (int) $this->tasks_done_count,
            ),
            'last_done_relative' => $this->when(
                array_key_exists('last_done_at', $this->getAttributes()),
                fn () => Jalali::relative($this->last_done_at === null ? null : \Illuminate\Support\Carbon::parse($this->last_done_at)),
            ),
            'members' => $this->whenLoaded('members', fn () => $this->members->map(fn ($m) => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'role' => $m->role,
                'name' => $m->user?->name,
                'initials' => $m->user?->initials(),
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
