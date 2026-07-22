<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\TaskRecurrence;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SpawnRecurrences extends Command
{
    protected $signature = 'recurrences:spawn';

    protected $description = 'Create real tasks from due recurrence templates and advance next_run_at';

    public function handle(): int
    {
        $due = TaskRecurrence::withoutGlobalScope('workspace')
            ->where('is_active', true)
            ->whereDate('next_run_at', '<=', today())
            ->get();

        foreach ($due as $recurrence) {
            $reminderAt = today()->setTimeFromTimeString(
                $recurrence->time instanceof Carbon ? $recurrence->time->format('H:i') : (string) $recurrence->time
            );

            $task = Task::create([
                'workspace_id' => $recurrence->workspace_id,
                'project_id' => $recurrence->project_id,
                'board_column_id' => $recurrence->board_column_id,
                'creator_id' => $recurrence->created_by,
                'title' => $recurrence->title,
                'description' => $recurrence->description,
                'weight' => $recurrence->weight,
                'due_date' => today(),
                'reminder_at' => $reminderAt,
                'recurrence_id' => $recurrence->id,
            ]);

            $assigneeIds = collect($recurrence->assignee_ids ?? [])->filter()->unique()->values();
            $task->assignees()->sync($assigneeIds->all());

            foreach (User::whereIn('id', $assigneeIds)->where('id', '!=', $recurrence->created_by)->get() as $assignee) {
                $assignee->notify(new TaskAssigned($task, 'وظیفه تکرارشونده'));
            }

            $recurrence->forceFill([
                'next_run_at' => $this->advance($recurrence),
            ])->save();
        }

        $this->info("spawned: {$due->count()}");

        return self::SUCCESS;
    }

    private function advance(TaskRecurrence $recurrence): Carbon
    {
        $current = Carbon::parse($recurrence->next_run_at);

        return match ($recurrence->frequency) {
            'weekly' => $current->addWeek(),
            'monthly' => $recurrence->day_of_month !== null
                ? $current->addMonthNoOverflow()->day(min($recurrence->day_of_month, $current->copy()->addMonthNoOverflow()->daysInMonth))
                : $current->addMonthNoOverflow(),
            default => $current->addDay(),
        };
    }
}
