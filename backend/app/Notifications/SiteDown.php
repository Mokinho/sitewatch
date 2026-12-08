<?php

namespace App\Notifications;

use App\Models\Incident;
use App\Models\Site;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SiteDown extends Notification implements ShouldQueue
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
            ->error()
            ->subject("🔴 {$this->site->name} is down")
            ->line("{$this->site->name} ({$this->site->url}) stopped responding.")
            ->line("Reason: {$this->incident->reason}")
            ->line('Detected at '.$this->incident->started_at->toDayDateTimeString().' (UTC).')
            ->line('SiteWatch will email you again when it recovers.');
    }
}
