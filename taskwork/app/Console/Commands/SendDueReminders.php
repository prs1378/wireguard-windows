<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\DueDateApproaching;
use Illuminate\Console\Command;

class SendDueReminders extends Command
{
    protected $signature = 'tasks:due-reminders';

    protected $description = 'Notify assignees of open tasks whose due date is tomorrow («یک روز مانده به مهلت»)';

    public function handle(): int
    {
        $tasks = Task::withoutGlobalScope('workspace')
            ->whereNull('completed_at')
            ->whereDate('due_date', today()->addDay())
            ->with('assignees')
            ->get();

        foreach ($tasks as $task) {
            foreach ($task->assignees as $assignee) {
                $assignee->notify(new DueDateApproaching($task));
            }
        }

        $this->info("due-tomorrow reminders sent for {$tasks->count()} task(s).");

        return self::SUCCESS;
    }
}
