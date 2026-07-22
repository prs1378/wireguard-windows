<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use Illuminate\Support\Facades\DB;

/**
 * Board card move (spec §6): update the column and reindex positions of the
 * affected column(s) inside one transaction.
 */
class MoveTask
{
    public function handle(Task $task, int $targetColumnId, int $targetPosition): Task
    {
        return DB::transaction(function () use ($task, $targetColumnId, $targetPosition) {
            $sourceColumnId = $task->board_column_id;

            $siblings = Task::query()
                ->where('project_id', $task->project_id)
                ->where('board_column_id', $targetColumnId)
                ->whereKeyNot($task->id)
                ->orderBy('position')
                ->pluck('id')
                ->all();

            array_splice($siblings, max(0, min($targetPosition, count($siblings))), 0, [$task->id]);

            foreach ($siblings as $position => $id) {
                Task::whereKey($id)->update([
                    'board_column_id' => $targetColumnId,
                    'position' => $position,
                ]);
            }

            if ($sourceColumnId !== null && $sourceColumnId !== $targetColumnId) {
                foreach (Task::query()
                    ->where('project_id', $task->project_id)
                    ->where('board_column_id', $sourceColumnId)
                    ->orderBy('position')
                    ->pluck('id') as $position => $id) {
                    Task::whereKey($id)->update(['position' => $position]);
                }
            }

            return $task->refresh();
        });
    }
}
