<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\ReminderFired;
use Illuminate\Console\Command;

class DispatchReminders extends Command
{
    protected $signature = 'reminders:dispatch';

    protected $description = 'Notify assignees of open tasks whose reminder time has arrived';

    public function handle(): int
    {
        $tasks = Task::withoutGlobalScope('workspace')
            ->with('assignees')
            ->whereNotNull('reminder_at')
            ->where('reminder_at', '<=', now())
            ->where('reminder_sent', false)
            ->whereNull('completed_at')
            ->get();

        foreach ($tasks as $task) {
            foreach ($task->assignees as $assignee) {
                $assignee->notify(new ReminderFired($task));
            }

            $task->forceFill(['reminder_sent' => true])->save();
        }

        $this->info("dispatched: {$tasks->count()}");

        return self::SUCCESS;
    }
}
