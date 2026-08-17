<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** Daily «یادآوری تاخیر»: one summary per user, not one ping per task. */
class DelayedTasksSummary extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $count, public string $sample) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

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
            'kind' => 'delay_nag',
            'task_id' => null,
            'title' => 'وظایف تاخیرخورده دارید ⚠️',
            'body' => $this->count === 1
                ? '«'.$this->sample.'» از مهلت انجام گذشته است.'
                : $this->count.' وظیفه از مهلت انجام گذشته‌اند؛ از جمله «'.$this->sample.'».',
        ];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $data = $this->toArray($notifiable);

        return (new WebPushMessage)
            ->title($data['title'])
            ->body($data['body'])
            ->icon('/icons/icon-192.png')
            ->badge('/icons/icon-192.png')
            ->dir('rtl')
            ->lang('fa')
            ->tag('delay-nag-'.$notifiable->id)
            ->data(['url' => '/tasks?tab=mine']);
    }
}
