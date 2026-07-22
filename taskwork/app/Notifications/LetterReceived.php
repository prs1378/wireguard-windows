<?php

namespace App\Notifications;

use App\Models\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LetterReceived extends Notification
{
    use Queueable;

    public function __construct(public Letter $letter, public string $senderName) {}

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
            'kind' => 'letter_received',
            'letter_id' => $this->letter->id,
            'title' => 'نامه جدید دریافت کردید',
            'body' => "{$this->senderName}: «{$this->letter->subject}» ({$this->letter->number})",
        ];
    }
}
