<?php

namespace App\Notifications;

use App\Models\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class LetterReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Letter $letter, public string $senderName) {}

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
            'kind' => 'letter_received',
            'letter_id' => $this->letter->id,
            'title' => 'نامه جدید دریافت کردید',
            'body' => "{$this->senderName}: «{$this->letter->subject}» ({$this->letter->number})",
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
