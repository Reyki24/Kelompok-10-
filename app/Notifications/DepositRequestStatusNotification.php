<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class DepositRequestStatusNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly int $depositRequestId,
        public readonly bool $opensQueue = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, deposit_request_id: int, opens_queue: bool}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'deposit_request_id' => $this->depositRequestId,
            'opens_queue' => $this->opensQueue,
        ];
    }
}
