<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Requests a site's URL and reports whether it is up and how fast it answered.
 * Any response below 400 counts as up; errors and timeouts count as down.
 */
class HttpChecker
{
    public function check(Site $site): CheckResult
    {
        $started = hrtime(true);

        try {
            $response = Http::timeout(config('sitewatch.http_timeout'))
                ->withUserAgent(config('sitewatch.user_agent'))
                ->get($site->url);

            $ms = $this->elapsedMs($started);

            return new CheckResult(
                status: $response->status() < 400 ? Site::STATUS_UP : Site::STATUS_DOWN,
                httpStatus: $response->status(),
                responseMs: $ms,
            );
        } catch (ConnectionException $e) {
            return new CheckResult(Site::STATUS_DOWN, null, null, $this->shorten('Connection failed: '.$e->getMessage()));
        } catch (Throwable $e) {
            return new CheckResult(Site::STATUS_DOWN, null, null, $this->shorten($e->getMessage()));
        }
    }

    private function elapsedMs(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }

    private function shorten(string $message): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', $message)), 250);
    }
}
