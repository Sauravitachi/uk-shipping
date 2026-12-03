<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FailedLabelAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $orderRef,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject('ACTION REQUIRED: Label Generation Failed ('.$this->orderRef.')')
            ->line('A paid shipment failed label generation after maximum retries.')
            ->line('Order Reference: '.$this->orderRef)
            ->line('Please review Horizon failed jobs and issue a manual label or refund.');
    }
}
