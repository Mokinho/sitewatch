<?php

namespace App\Notifications;

use App\Models\Incident;
use App\Models\Site;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SiteRecovered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Site $site, public Incident $incident) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->success()
            ->subject("🟢 {$this->site->name} is back up")
            ->line("{$this->site->name} ({$this->site->url}) is responding again.")
            ->line('It was down for about '.$this->incident->durationMinutes().' minute(s).');
    }
}
