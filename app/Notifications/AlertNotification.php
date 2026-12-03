<?php

namespace App\Notifications;

use App\Enums\AlertType;
use App\Models\Alert;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AlertNotification extends Notification
{
    public function __construct(public readonly Alert $alert) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $alert = $this->alert;
        $campaign = $alert->campaign;

        $subject = match ($alert->type) {
            AlertType::Recovery => "Recovered: {$alert->metric->short()} on {$campaign->name}",
            default => '['.$alert->severity->label()."] {$alert->metric->short()} {$alert->metric->direction()} limit on {$campaign->name}",
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->line($alert->message)
            ->line('Value: '.$alert->metric->format($alert->value ?? 0))
            ->line('Limit: '.$alert->metric->format($alert->threshold))
            ->line('Window: '.$alert->window_start->toDateString().' to '.$alert->window_end->toDateString());

        $totals = $alert->context['totals'] ?? [];
        if ($totals) {
            $mail->line(sprintf(
                'Spend %s, impressions %s, clicks %s, leads %s, revenue %s.',
                number_format($totals['spend'], 2),
                number_format($totals['impressions']),
                number_format($totals['clicks']),
                number_format($totals['leads']),
                number_format($totals['revenue'], 2),
            ));
        }

        return $mail->action('Open campaign', route('campaigns.show', $campaign));
    }
}
