<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Weighted progress (spec §6): progress = Σ weight(completed) / Σ weight(all).
 * Each breakdown has four segments: done / in-progress (open with at least one
 * checked checklist item) / delayed / remaining. A task counts once, with
 * precedence done > delayed > in-progress > remaining. Cached for 60 seconds.
 */
class ProjectStatsService
{
    /** Invalidate cached stats for a project (called on every task change). */
    public static function bump(int $projectId): void
    {
        Cache::forever("project:{$projectId}:stats-ver", (int) Cache::get("project:{$projectId}:stats-ver", 0) + 1);
    }

    public function forProject(Project $project, User $user): array
    {
        $version = (int) Cache::get("project:{$project->id}:stats-ver", 0);

        return Cache::remember(
            "project:{$project->id}:stats:v{$version}:u{$user->id}",
            60,
            fn () => [
                'overall' => $this->segments($project->tasks()->getQuery()),
                'mine' => $this->segments($project->tasks()->assignedTo($user)->getQuery()),
                'others' => $this->segments(
                    $project->tasks()
                        ->whereDoesntHave('assignees', fn ($q) => $q->whereKey($user->id))
                        ->getQuery()
                ),
                'columns' => $this->columnBars($project),
            ],
        );
    }

    /**
     * Weighted percent for the projects grid card.
     */
    public function weightedPercent(Project $project): int
    {
        $totals = $project->tasks()
            ->selectRaw('coalesce(sum(weight), 0) as total_weight')
            ->selectRaw('coalesce(sum(case when completed_at is not null then weight else 0 end), 0) as done_weight')
            ->first();

        $total = (int) ($totals->total_weight ?? 0);

        return $total === 0 ? 0 : (int) round(($totals->done_weight / $total) * 100);
    }

    /**
     * @return array{done: int, in_progress: int, delayed: int, remaining: int, total_weight: int}
     */
    private function segments(Builder $tasks): array
    {
        $rows = (clone $tasks)
            ->withCount(['checklistItems as checked_items_count' => fn ($q) => $q->where('is_done', true)])
            ->get(['tasks.id', 'tasks.weight', 'tasks.completed_at', 'tasks.due_date']);

        $weights = ['done' => 0, 'delayed' => 0, 'in_progress' => 0, 'remaining' => 0];

        foreach ($rows as $task) {
            $bucket = match (true) {
                $task->completed_at !== null => 'done',
                $task->due_date !== null && $task->due_date->lt(today()) => 'delayed',
                ($task->checked_items_count ?? 0) > 0 => 'in_progress',
                default => 'remaining',
            };
            $weights[$bucket] += $task->weight;
        }

        $total = array_sum($weights);
        $percent = fn (int $w) => $total === 0 ? 0 : (int) round(($w / $total) * 100);

        return [
            'done' => $percent($weights['done']),
            'in_progress' => $percent($weights['in_progress']),
            'delayed' => $percent($weights['delayed']),
            'remaining' => $percent($weights['remaining']),
            'total_weight' => $total,
        ];
    }

    /**
     * Per-column weighted completion for «وضعیت پیشرفت بورد پروژه».
     *
     * @return array<int, array{id: int, title: string, color: string, percent: int, count: int}>
     */
    private function columnBars(Project $project): array
    {
        return $project->boardColumns()->orderBy('position')->get()
            ->map(function ($column) use ($project) {
                $totals = Task::query()
                    ->where('project_id', $project->id)
                    ->where('board_column_id', $column->id)
                    ->selectRaw('coalesce(sum(weight), 0) as total_weight')
                    ->selectRaw('coalesce(sum(case when completed_at is not null then weight else 0 end), 0) as done_weight')
                    ->selectRaw('count(*) as cnt')
                    ->first();

                $total = (int) $totals->total_weight;

                return [
                    'id' => $column->id,
                    'title' => $column->title,
                    'color' => $column->color,
                    'percent' => $total === 0 ? 0 : (int) round(($totals->done_weight / $total) * 100),
                    'count' => (int) $totals->cnt,
                ];
            })
            ->all();
    }
}
