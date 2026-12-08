<?php

namespace Tests\Feature;

use App\Jobs\CheckSite;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckDueSitesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_sites_whose_interval_has_passed_are_queued(): void
    {
        Queue::fake();

        $neverChecked = Site::factory()->create();
        $due = Site::factory()->checkedMinutesAgo(6)->create(['check_interval_minutes' => 5]);
        $notDue = Site::factory()->checkedMinutesAgo(2)->create(['check_interval_minutes' => 5]);
        $paused = Site::factory()->create(['is_active' => false]);

        $this->artisan('sites:check')
            ->expectsOutput('Queued 2 site check(s).')
            ->assertSuccessful();

        Queue::assertPushed(CheckSite::class, 2);
        Queue::assertPushed(CheckSite::class, fn (CheckSite $job) => $job->site->is($neverChecked));
        Queue::assertPushed(CheckSite::class, fn (CheckSite $job) => $job->site->is($due));
        Queue::assertNotPushed(CheckSite::class, fn (CheckSite $job) => $job->site->is($notDue) || $job->site->is($paused));
    }

    public function test_the_all_option_queues_every_active_site(): void
    {
        Queue::fake();
        Site::factory()->checkedMinutesAgo(1)->count(3)->create();
        Site::factory()->create(['is_active' => false]);

        $this->artisan('sites:check --all')->assertSuccessful();

        Queue::assertPushed(CheckSite::class, 3);
    }
}
