<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * OS/phone push for chat messages only — in-app badge/toast is handled by the
 * MessageSent broadcast, so this channel stays webpush-only (no bell spam).
 */
class NewChatMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $senderName,
        public string $excerpt,
        public int $conversationId,
    ) {}

    public function via(object $notifiable): array
    {
        // No subscription → nothing to send (also keeps envs without the
        // bcmath/gmp extension from constructing the push client needlessly).
        return method_exists($notifiable, 'pushSubscriptions') && $notifiable->pushSubscriptions()->exists()
            ? [WebPushChannel::class]
            : [];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('پیام جدید از '.$this->senderName)
            ->body($this->excerpt)
            ->icon('/icons/icon-192.png')
            ->badge('/icons/icon-192.png')
            ->dir('rtl')
            ->lang('fa')
            ->tag('chat-'.$this->conversationId)
            ->data(['url' => '/chat?c='.$this->conversationId]);
    }
}
