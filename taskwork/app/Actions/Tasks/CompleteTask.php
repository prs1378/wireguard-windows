<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class CompleteTask
{
    /**
     * @throws AuthorizationException
     */
    public function handle(Task $task, User $user): Task
    {
        if (! $task->canBeCompletedBy($user)) {
            throw new AuthorizationException('فقط مسئولین یا مدیران می‌توانند این وظیفه را تکمیل کنند.');
        }

        $task->forceFill([
            'completed_at' => now(),
            'completed_by' => $user->id,
        ])->save();

        return $task;
    }

    /**
     * @throws AuthorizationException
     */
    public function reopen(Task $task, User $user): Task
    {
        if (! $task->canBeCompletedBy($user)) {
            throw new AuthorizationException('فقط مسئولین یا مدیران می‌توانند این وظیفه را بازگردانی کنند.');
        }

        $task->forceFill([
            'completed_at' => null,
            'completed_by' => null,
        ])->save();

        return $task;
    }
}
