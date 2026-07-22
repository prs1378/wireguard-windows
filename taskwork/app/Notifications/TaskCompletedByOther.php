<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class TaskCompletedByOther extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public string $completerName) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        // Only spin up the webpush channel for users who actually subscribed.
        if (method_exists($notifiable, 'pushSubscriptions') && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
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

    /** OS-level notification (Windows/Android notification center). */
    public function toWebPush(object $notifiable): WebPushMessage
    {
        $data = $this->toArray($notifiable);

        return (new WebPushMessage)
            ->title($data['title'])
            ->body($data['body'] ?? '')
            ->icon('/icons/icon-192.png')
            ->badge('/icons/icon-192.png')
            ->dir('rtl')
            ->lang('fa')
            ->tag($data['kind'])
            ->data(['url' => '/dashboard']);
    }
}
