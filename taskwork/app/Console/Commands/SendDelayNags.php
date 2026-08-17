<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use App\Notifications\DelayedTasksSummary;
use Illuminate\Console\Command;

class SendDelayNags extends Command
{
    protected $signature = 'tasks:delay-nags';

    protected $description = 'Send each user a daily summary of their delayed (overdue, still open) tasks';

    public function handle(): int
    {
        $delayed = Task::withoutGlobalScope('workspace')
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->with('assignees:id')
            ->get();

        /** @var array<int, array{count: int, sample: string}> $perUser */
        $perUser = [];
        foreach ($delayed as $task) {
            foreach ($task->assignees as $assignee) {
                $perUser[$assignee->id]['count'] = ($perUser[$assignee->id]['count'] ?? 0) + 1;
                $perUser[$assignee->id]['sample'] ??= $task->title;
            }
        }

        foreach ($perUser as $userId => $info) {
            User::find($userId)?->notify(new DelayedTasksSummary($info['count'], $info['sample']));
        }

        $this->info('delay nags sent to '.count($perUser).' user(s).');

        return self::SUCCESS;
    }
}
