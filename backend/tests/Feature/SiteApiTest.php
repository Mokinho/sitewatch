<?php

namespace Tests\Feature;

use App\Jobs\CheckSite;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_adding_a_site_saves_it_and_queues_a_first_check(): void
    {
        Queue::fake();

        $this->postJson('/api/sites', [
            'name' => 'My Shop',
            'url' => 'https://shop.example.com/',
            'check_interval_minutes' => 15,
        ])
            ->assertCreated()
            ->assertJsonPath('data.url', 'https://shop.example.com')
            ->assertJsonPath('data.status', 'unknown');

        Queue::assertPushed(CheckSite::class);
        $this->assertDatabaseHas('sites', ['user_id' => $this->user->id, 'url' => 'https://shop.example.com']);
    }

    public function test_site_input_is_validated(): void
    {
        $this->postJson('/api/sites', ['name' => '', 'url' => 'ftp://nope', 'check_interval_minutes' => 7])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'url', 'check_interval_minutes']);
    }

    public function test_the_same_url_cannot_be_added_twice(): void
    {
        Queue::fake();
        Site::factory()->for($this->user)->create(['url' => 'https://shop.example.com']);

        $this->postJson('/api/sites', ['name' => 'Again', 'url' => 'https://shop.example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url');
    }

    public function test_an_account_is_limited_to_the_configured_number_of_sites(): void
    {
        Queue::fake();
        config(['sitewatch.max_sites' => 2]);
        Site::factory()->for($this->user)->count(2)->create();

        $this->postJson('/api/sites', ['name' => 'Third', 'url' => 'https://third.example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => 'up to 2 sites']);
    }

    public function test_a_new_site_gets_the_default_interval(): void
    {
        Queue::fake();
        config(['sitewatch.intervals' => [15, 30, 60], 'sitewatch.default_interval' => 15]);

        $this->postJson('/api/sites', ['name' => 'Shop', 'url' => 'https://shop.example.com'])
            ->assertCreated()
            ->assertJsonPath('data.check_interval_minutes', 15);

        $this->postJson('/api/sites', ['name' => 'Fast', 'url' => 'https://fast.example.com', 'check_interval_minutes' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('check_interval_minutes');
    }

    public function test_users_only_see_their_own_sites(): void
    {
        Site::factory()->for($this->user)->create(['name' => 'Mine']);
        $other = Site::factory()->create(['name' => 'Not mine']);

        $this->getJson('/api/sites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');

        $this->getJson("/api/sites/{$other->id}")->assertForbidden();
        $this->patchJson("/api/sites/{$other->id}", ['name' => 'Hijacked'])->assertForbidden();
        $this->deleteJson("/api/sites/{$other->id}")->assertForbidden();
    }

    public function test_a_site_can_be_updated_and_deleted(): void
    {
        $site = Site::factory()->for($this->user)->create();

        $this->patchJson("/api/sites/{$site->id}", ['name' => 'Renamed', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/sites/{$site->id}")->assertNoContent();
        $this->assertModelMissing($site);
    }

    public function test_uptime_is_calculated_from_the_last_24_hours(): void
    {
        $site = Site::factory()->for($this->user)->create();
        $site->checks()->createMany([
            ['status' => 'up', 'http_status' => 200, 'response_ms' => 100, 'checked_at' => now()->subHours(1)],
            ['status' => 'up', 'http_status' => 200, 'response_ms' => 300, 'checked_at' => now()->subHours(2)],
            ['status' => 'up', 'http_status' => 200, 'response_ms' => 200, 'checked_at' => now()->subHours(3)],
            ['status' => 'down', 'http_status' => 500, 'response_ms' => null, 'checked_at' => now()->subHours(4)],
            ['status' => 'down', 'http_status' => 500, 'response_ms' => null, 'checked_at' => now()->subDays(3)],
        ]);

        $this->getJson("/api/sites/{$site->id}")
            ->assertOk()
            ->assertJsonPath('data.uptime_24h', 75)
            ->assertJsonPath('data.avg_response_ms_24h', 200);
    }

    public function test_check_now_runs_a_check_immediately(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $site = Site::factory()->for($this->user)->create();

        $this->postJson("/api/sites/{$site->id}/check")
            ->assertOk()
            ->assertJsonPath('data.status', 'up')
            ->assertJsonPath('data.last_http_status', 200);
    }

    public function test_history_endpoints_return_checks_incidents_and_dns(): void
    {
        $site = Site::factory()->for($this->user)->create(['url' => 'https://shop.example.com']);
        $site->checks()->create(['status' => 'up', 'http_status' => 200, 'response_ms' => 120, 'checked_at' => now()->subMinutes(5)]);
        $site->checks()->create(['status' => 'up', 'http_status' => 200, 'response_ms' => 120, 'checked_at' => now()->subDays(2)]);
        $site->incidents()->create(['reason' => 'HTTP 500', 'started_at' => now()->subHour(), 'resolved_at' => now()->subMinutes(30)]);

        $this->getJson("/api/sites/{$site->id}/checks?hours=24")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/sites/{$site->id}/incidents")
            ->assertOk()
            ->assertJsonPath('data.0.duration_minutes', 30)
            ->assertJsonPath('data.0.ongoing', false);
        $this->getJson("/api/sites/{$site->id}/dns")
            ->assertOk()
            ->assertJsonPath('host', 'shop.example.com')
            ->assertJsonPath('records.0.type', 'A');
    }

    public function test_summary_counts_sites_by_status(): void
    {
        Site::factory()->for($this->user)->up()->create();
        Site::factory()->for($this->user)->up()->create();
        Site::factory()->for($this->user)->down()->create();

        $this->getJson('/api/summary')
            ->assertOk()
            ->assertJsonPath('sites', 3)
            ->assertJsonPath('up', 2)
            ->assertJsonPath('down', 1);
    }
}
