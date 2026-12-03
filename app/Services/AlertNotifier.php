<?php

namespace App\Services;

use App\Models\Alert;
use App\Notifications\AlertNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AlertNotifier
{
    /** Mail the alert to the campaign recipients. A mail failure must not stop an evaluation run. */
    public function send(Alert $alert): bool
    {
        $recipients = $alert->campaign->recipients();

        if ($recipients === []) {
            return false;
        }

        try {
            Notification::route('mail', $recipients)->notify(new AlertNotification($alert));
            $alert->forceFill(['notified_at' => now()])->save();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
