<?php

namespace App\Providers;

use App\Services\Contracts\DnsResolver;
use App\Services\Contracts\SslInspector;
use App\Services\NativeDnsResolver;
use App\Services\StreamSslInspector;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        // "Check now" makes a real outbound request, so keep it modest.
        RateLimiter::for('manual-check', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
