<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskCompletedByOther extends Notification
{
    use Queueable;

    public function __construct(public Task $task, public string $completerName) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'task_completed',
            'task_id' => $this->task->id,
            'title' => 'وظیفه شما تکمیل شد',
            'body' => "{$this->completerName} وظیفه «{$this->task->title}» را تکمیل کرد",
        ];
    }
}
