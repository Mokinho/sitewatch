<?php

namespace App\Console\Commands;

use App\Jobs\CheckSite;
use App\Models\Site;
use Illuminate\Console\Command;

class CheckDueSites extends Command
{
    protected $signature = 'sites:check {--all : Check every active site, due or not}';

    protected $description = 'Queue a check for every active site whose interval has passed';

    public function handle(): int
    {
        $query = $this->option('all')
            ? Site::where('is_active', true)
            : Site::due();

        $count = 0;
        $query->with('user')->chunkById(100, function ($sites) use (&$count) {
            foreach ($sites as $site) {
                CheckSite::dispatch($site);
                $count++;
            }
        });

        $this->info("Queued {$count} site check(s).");

        return self::SUCCESS;
    }
}
