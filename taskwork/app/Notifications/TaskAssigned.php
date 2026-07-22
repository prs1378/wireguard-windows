<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskAssigned extends Notification
{
    use Queueable;

    public function __construct(public Task $task, public string $assignerName) {}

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
            'kind' => 'task_assigned',
            'task_id' => $this->task->id,
            'title' => 'وظیفه جدید به شما واگذار شد',
            'body' => "{$this->assignerName}: «{$this->task->title}»",
        ];
    }
}
