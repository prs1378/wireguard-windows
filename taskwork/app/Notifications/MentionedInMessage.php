<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentionedInMessage extends Notification
{
    use Queueable;

    public function __construct(public Message $message, public string $senderName, public string $conversationTitle) {}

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
            'kind' => 'mentioned',
            'conversation_id' => $this->message->conversation_id,
            'title' => 'در گفتگو از شما نام برده شد',
            'body' => "{$this->senderName} در «{$this->conversationTitle}»: ".str($this->message->body ?? '')->limit(60),
        ];
    }
}
