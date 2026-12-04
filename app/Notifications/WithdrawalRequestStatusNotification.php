<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class WithdrawalRequestStatusNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly int $withdrawalRequestId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, withdrawal_request_id: int}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'withdrawal_request_id' => $this->withdrawalRequestId,
        ];
    }
}
