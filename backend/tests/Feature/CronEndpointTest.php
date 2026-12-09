<?php

namespace Tests\Feature;

use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_checks_the_sites_that_are_due(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $due = Site::factory()->create();
        $notDue = Site::factory()->checkedMinutesAgo(1)->create(['check_interval_minutes' => 15]);

        $this->getJson('/api/cron/run')
            ->assertOk()
            ->assertJsonPath('result', 'Queued 1 site check(s).');

        $this->assertSame('up', $due->fresh()->status);
        $this->assertSame(0, $notDue->checks()->count());
    }

    public function test_meta_exposes_the_limits(): void
    {
        config(['sitewatch.intervals' => [15, 30, 60], 'sitewatch.max_sites' => 5]);

        $this->getJson('/api/meta')
            ->assertOk()
            ->assertJsonPath('intervals', [15, 30, 60])
            ->assertJsonPath('max_sites', 5);
    }

    public function test_a_configured_token_is_required(): void
    {
        config(['sitewatch.cron_token' => 'secret']);

        $this->getJson('/api/cron/run')->assertForbidden();
        $this->getJson('/api/cron/run?token=secret')->assertOk();
    }
}
