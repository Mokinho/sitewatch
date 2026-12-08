<?php

namespace Tests\Feature;

use App\Jobs\CheckSite;
use App\Models\Site;
use App\Notifications\SiteDown;
use App\Notifications\SiteRecovered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CheckSiteJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_healthy_site_is_marked_up_and_the_check_is_recorded(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        Notification::fake();
        $site = Site::factory()->create();

        CheckSite::dispatchSync($site);

        $site->refresh();
        $this->assertSame('up', $site->status);
        $this->assertSame(200, $site->last_http_status);
        $this->assertNotNull($site->last_checked_at);
        $this->assertDatabaseHas('site_checks', ['site_id' => $site->id, 'status' => 'up', 'http_status' => 200]);
        Notification::assertNothingSent();
    }

    public function test_an_error_response_opens_an_incident_and_emails_the_owner(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);
        Notification::fake();
        $site = Site::factory()->up()->create();

        CheckSite::dispatchSync($site);

        $this->assertSame('down', $site->fresh()->status);
        $this->assertDatabaseHas('incidents', ['site_id' => $site->id, 'reason' => 'HTTP 500', 'resolved_at' => null]);
        Notification::assertSentTo($site->user, SiteDown::class);
    }

    public function test_a_site_that_stays_down_does_not_send_repeat_alerts(): void
    {
        Http::fake(['*' => Http::response('boom', 503)]);
        Notification::fake();
        $site = Site::factory()->down()->create();
        $site->incidents()->create(['reason' => 'HTTP 503', 'started_at' => now()->subMinutes(10)]);

        CheckSite::dispatchSync($site);

        $this->assertSame(1, $site->incidents()->count());
        Notification::assertNothingSent();
    }

    public function test_recovery_closes_the_incident_and_sends_a_recovery_email(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        Notification::fake();
        $site = Site::factory()->down()->create();
        $incident = $site->incidents()->create(['reason' => 'HTTP 500', 'started_at' => now()->subMinutes(20)]);

        CheckSite::dispatchSync($site);

        $this->assertSame('up', $site->fresh()->status);
        $this->assertNotNull($incident->fresh()->resolved_at);
        Notification::assertSentTo($site->user, SiteRecovered::class);
    }

    public function test_a_connection_failure_counts_as_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('Could not resolve host'));
        Notification::fake();
        $site = Site::factory()->create();

        CheckSite::dispatchSync($site);

        $check = $site->checks()->first();
        $this->assertSame('down', $check->status);
        $this->assertNull($check->http_status);
        $this->assertStringContainsString('Could not resolve host', $check->error);
        Notification::assertSentTo($site->user, SiteDown::class);
    }

    public function test_the_ssl_expiry_is_read_for_https_sites_and_cached(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $site = Site::factory()->create(['url' => 'https://secure.example.com']);

        CheckSite::dispatchSync($site);
        CheckSite::dispatchSync($site->fresh());

        $site->refresh();
        $this->assertNotNull($site->ssl_expires_at);
        $this->assertSame(1, $this->ssl->calls, 'The certificate should only be read once per refresh window.');
        $this->assertEqualsWithDelta(60, $site->sslDaysLeft(), 1);
    }

    public function test_plain_http_sites_skip_the_ssl_check(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $site = Site::factory()->create(['url' => 'http://plain.example.com']);

        CheckSite::dispatchSync($site);

        $this->assertSame(0, $this->ssl->calls);
        $this->assertNull($site->fresh()->ssl_expires_at);
    }
}
