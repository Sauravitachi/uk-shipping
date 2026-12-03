<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LabelGenerationFailed;
use App\Notifications\FailedLabelAlertNotification;
use Illuminate\Support\Facades\Notification;

class FailedLabelAlertListener
{
    public function handle(LabelGenerationFailed $event): void
    {
        $adminEmail = (string) config('shipping.alerts.admin_email', '');

        if ($adminEmail === '') {
            return;
        }

        Notification::route('mail', $adminEmail)
            ->notify(new FailedLabelAlertNotification($event->orderRef));
    }
}
