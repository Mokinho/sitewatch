<?php

namespace App\Jobs;

use App\Models\Site;
use App\Notifications\SiteDown;
use App\Notifications\SiteRecovered;
use App\Services\CheckResult;
use App\Services\Contracts\SslInspector;
use App\Services\HttpChecker;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Checks one site, records the result, opens or closes incidents
 * and emails the owner when the site goes down or comes back.
 */
class CheckSite implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Release the uniqueness lock after 5 minutes even if a worker dies mid-check. */
    public int $uniqueFor = 300;

    public function __construct(public Site $site) {}

    public function uniqueId(): string
    {
        return (string) $this->site->id;
    }

    public function handle(HttpChecker $checker, SslInspector $ssl): void
    {
        $site = $this->site;
        $result = $checker->check($site);
        $previous = $site->status;

        DB::transaction(function () use ($site, $result) {
            $site->checks()->create([
                'status' => $result->status,
                'http_status' => $result->httpStatus,
                'response_ms' => $result->responseMs,
                'error' => $result->error,
                'checked_at' => now(),
            ]);

            $site->forceFill([
                'status' => $result->status,
                'last_http_status' => $result->httpStatus,
                'last_response_ms' => $result->responseMs,
                'last_checked_at' => now(),
            ])->save();
        });

        $this->handleStatusChange($site, $previous, $result);

        if ($site->needsSslRefresh()) {
            $site->forceFill([
                'ssl_expires_at' => $ssl->expiresAt($site->host()),
                'ssl_checked_at' => now(),
            ])->save();
        }
    }

    private function handleStatusChange(Site $site, string $previous, CheckResult $result): void
    {
        if (! $result->isUp() && $previous !== Site::STATUS_DOWN) {
            $incident = $site->incidents()->create([
                'reason' => $result->reason(),
                'started_at' => now(),
            ]);
            $site->user->notify(new SiteDown($site, $incident));

            return;
        }

        if ($result->isUp() && $previous === Site::STATUS_DOWN && ($incident = $site->openIncident())) {
            $incident->update(['resolved_at' => now()]);
            $site->user->notify(new SiteRecovered($site, $incident));
        }
    }
}
