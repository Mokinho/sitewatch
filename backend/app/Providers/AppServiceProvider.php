<?php

namespace App\Providers;

use App\Mail\BrevoTransport;
use App\Services\Contracts\DnsResolver;
use App\Services\Contracts\SslInspector;
use App\Services\NativeDnsResolver;
use App\Services\StreamSslInspector;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SslInspector::class, StreamSslInspector::class);
        $this->app->bind(DnsResolver::class, NativeDnsResolver::class);
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', fn () => new BrevoTransport(config('services.brevo.key')));

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Confirm your email for SiteWatch')
            ->greeting('Welcome to SiteWatch, '.$notifiable->name.'!')
            ->line('Confirm your email address to start monitoring your websites.')
            ->action('Confirm email', $url)
            ->line('This link expires in 60 minutes. If you didn’t create a SiteWatch account, you can ignore this email.'));

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        // "Check now" makes a real outbound request, so keep it modest.
        RateLimiter::for('cron', fn (Request $request) => Limit::perMinute(4)->by($request->ip()));

        RateLimiter::for('manual-check', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
